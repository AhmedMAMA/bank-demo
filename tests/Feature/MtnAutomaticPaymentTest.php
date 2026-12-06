<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Order_Items;
use App\Models\Payments;
use App\Models\Products;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MtnAutomaticPaymentTest extends TestCase
{
    use RefreshDatabase;

    private function preparePayment(): array
    {
        config([
            'cache.default' => 'array', 'mtn.enabled' => true,
            'mtn.base_url' => 'https://sandbox.momodeveloper.mtn.com',
            'mtn.target_environment' => 'sandbox', 'mtn.currency' => 'EUR',
            'mtn.subscription_key' => 'test-only', 'mtn.api_user' => 'test-only',
            'mtn.api_key' => 'test-only',
        ]);
        Cache::flush();
        Http::preventStrayRequests();
        $user = User::factory()->create(['email_verified_at' => now()]);
        $product = new Products();
        $product->nom = 'Produit test'; $product->price_unit = 500;
        $product->sale_unit = 'piece'; $product->stock_available = 3;
        $product->is_active = true; $product->save();
        $order = Order::newOrder($user->id);
        $item = new Order_Items();
        $item->order_id = $order->id; $item->product_id = $product->id;
        $item->product_name = $product->nom; $item->sale_unit = 'piece';
        $item->quantity = 2; $item->unit_price_amount = 500; $item->line_total_amount = 1000;
        $item->save(); $order->refreshTotal();
        $response = $this->actingAs($user)->postJson(route('mtn.start'), ['order_id' => $order->id]);
        $response->assertOk();
        return [$order, $product, Payments::findOrFail($response->json('payment.id')), $user];
    }

    private function remote(Payments $payment, string $status, string $amount = '1000'): void
    {
        Http::fake([
            'https://sandbox.momodeveloper.mtn.com/collection/token/' => Http::response([
                'access_token' => 'test-only', 'expires_in' => 3600,
            ]),
            'https://sandbox.momodeveloper.mtn.com/collection/v1_0/requesttopay/*' => Http::response([
                'externalId' => $payment->reference, 'amount' => $amount,
                'currency' => 'EUR', 'status' => $status,
            ]),
        ]);
    }

    public function test_worker_closes_simulated_order_without_stock_decrement(): void
    {
        [$order, $product, $payment] = $this->preparePayment();
        $this->assertEquals(3, $product->fresh()->stock_available);
        $this->assertEquals(2, $product->fresh()->reserved_stock);
        $payment->submitted_at = now(); $payment->save();
        $this->remote($payment, 'SUCCESSFUL');
        // Aucun navigateur nécessaire : la commande effectue la confirmation.
        $this->artisan('payments:reconcile-mtn')->assertExitCode(0);
        $this->artisan('payments:reconcile-mtn')->assertExitCode(0);
        $this->getJson(route('mtn.cashier.status', $payment->id))->assertOk()->assertJsonPath('status', 'succeeded');
        $this->assertSame('paid', $order->fresh()->status);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'is_simulated' => true]);
        $this->assertNull(Order::currentOrder($order->cashier_id));
        // Ajouter le produit suivant crée une nouvelle commande sans effacer l'historique.
        $this->postJson(route('addproduct', $product->id))->assertOk();
        $next = Order::currentOrder($order->cashier_id);
        $this->assertNotNull($next);
        $this->assertNotEquals($order->id, $next->id);
        $this->assertSame(1, $order->items()->count());
        $this->assertEquals(3, $product->fresh()->stock_available);
        $this->assertEquals(0, $product->fresh()->reserved_stock);
        $this->assertSame('released', DB::table('payment_stock_reservations')->first()->status);
    }

    public function test_failed_payment_releases_reservation_without_decreasing_stock(): void
    {
        [$order, $product, $payment] = $this->preparePayment();
        $payment->submitted_at = now(); $payment->save();
        $this->remote($payment, 'FAILED');
        $this->artisan('payments:reconcile-mtn')->assertExitCode(0);
        $this->assertSame('draft', $order->fresh()->status);
        $this->assertEquals(3, $product->fresh()->stock_available);
        $this->assertEquals(0, $product->fresh()->reserved_stock);
    }

    public function test_wrong_amount_never_marks_order_paid(): void
    {
        [$order, $product, $payment] = $this->preparePayment();
        $payment->submitted_at = now(); $payment->save();
        $this->remote($payment, 'SUCCESSFUL', '999');
        $this->artisan('payments:reconcile-mtn')->assertExitCode(0);
        $this->assertSame('pending_payment', $order->fresh()->status);
        $this->assertTrue($payment->fresh()->needs_review);
        $this->assertEquals(3, $product->fresh()->stock_available);
    }

    public function test_unsent_expired_link_releases_stock_but_sent_request_does_not(): void
    {
        [$order, $product, $payment] = $this->preparePayment();
        $payment->expires_at = now()->subMinute(); $payment->save();
        $this->artisan('payments:reconcile-mtn')->assertExitCode(0);
        $this->assertSame('expired', $payment->fresh()->status);
        $this->assertEquals(0, $product->fresh()->reserved_stock);
    }

    public function test_submitted_request_is_not_expired_by_local_link_deadline(): void
    {
        [$order, $product, $payment] = $this->preparePayment();
        $payment->expires_at = now()->subMinute(); $payment->submitted_at = now()->subMinutes(2); $payment->save();
        $this->remote($payment, 'PENDING');
        $this->artisan('payments:reconcile-mtn')->assertExitCode(0);
        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertEquals(2, $product->fresh()->reserved_stock);
    }

    public function test_cash_cannot_consume_stock_reserved_for_another_payment(): void
    {
        [$order, $product] = $this->preparePayment();
        $other = User::factory()->create(['email_verified_at' => now()]);
        $this->actingAs($other)->postJson(route('addproduct', $product->id))->assertOk();
        $cart = Order::currentOrder($other->id);
        // Une seule unité non réservée reste disponible.
        $this->postJson(route('addproduct', $product->id))->assertUnprocessable();
        $this->postJson(route('payments.cash'), ['order_id' => $cart->id, 'cash_get' => 500])->assertOk();
        $this->assertEquals(2, $product->fresh()->stock_available);
        $this->assertEquals(2, $product->fresh()->reserved_stock);
    }

    public function test_repeated_start_and_submit_do_not_create_a_second_remote_request(): void
    {
        [$order, $product, $payment] = $this->preparePayment();
        $again = $this->postJson(route('mtn.start'), ['order_id' => $order->id]);
        $again->assertOk()->assertJsonPath('payment.id', $payment->id);
        $this->assertSame(1, Payments::where('order_id', $order->id)->count());
        $this->assertEquals(2, $product->fresh()->reserved_stock);
        $token = basename(parse_url($again->json('payment.url'), PHP_URL_PATH));
        Http::fake([
            'https://sandbox.momodeveloper.mtn.com/collection/token/' => Http::response([
                'access_token' => 'test-only', 'expires_in' => 3600,
            ]),
            'https://sandbox.momodeveloper.mtn.com/collection/v1_0/requesttopay' => Http::response([], 202),
        ]);
        $url = route('mtn.public.submit', ['token' => $token]);
        $this->postJson($url, ['phone' => '56733123453'])->assertStatus(202);
        $this->postJson($url, ['phone' => '56733123453'])->assertStatus(409);
        // Un appel de token et un seul POST requesttopay.
        Http::assertSentCount(2);
    }

}
