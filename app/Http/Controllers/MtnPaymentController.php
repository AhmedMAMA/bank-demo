<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payments;
use App\Models\User;
use App\Services\MtnMomoService;
use App\Services\MtnPaymentSynchronizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Linkxtr\QrCode\Facades\QrCode;

class MtnPaymentController extends Controller
{
    public function start(Request $request, MtnMomoService $mtn)
    {
        $data = $request->validate(['order_id' => ['required', 'integer']]);
        $mtn->assertConfigured();
        $token = Str::random(64);
        $payment = DB::transaction(function () use ($request, $data, $token) {
            User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $order = Order::whereKey($data['order_id'])->where('cashier_id', $request->user()->id)
                ->lockForUpdate()->firstOrFail();
            // Reprendre une tentative existante, sans créer de deuxième débit.
            if ($order->status === 'pending_payment') {
                return Payments::where('order_id', $order->id)->where('provider', 'mtn')->where('is_simulated', true)
                    ->where('status', 'pending')->firstOrFail();
            }
            abort_unless($order->status === 'draft', 409, 'Commande déjà traitée.');
            abort_if(Order::where('cashier_id', $request->user()->id)->where('status', 'pending_payment')->exists(),
                409, 'Un autre paiement est en attente.');
            $items = $order->items()->get();
            abort_if($items->isEmpty(), 422, 'Panier vide.');
            $order->refreshTotal();
            abort_unless($order->currency === 'XOF' && $order->total_amount > 0
                && $order->total_amount <= 9999999999999, 422, 'Montant ou devise non pris en charge.');
            $quantities = [];
            foreach ($items as $item) {
                $qty = (float) $item->quantity;
                abort_unless($qty > 0 && floor($qty) === $qty, 422, 'Quantités entières uniquement.');
                $quantities[$item->product_id] = ($quantities[$item->product_id] ?? 0) + (int) $qty;
            }
            $payment = Payments::create([
                'order_id' => $order->id, 'reference' => (string) Str::uuid(),
                'method' => 'mobile_money', 'channel' => 'web_qr', 'provider' => 'mtn',
                'amount' => $order->total_amount, 'currency' => $order->currency,
                'provider_amount' => $order->total_amount, 'provider_currency' => 'EUR',
                'status' => 'pending', 'is_simulated' => true,
                'public_token_hash' => hash('sha256', $token),
                'public_token_encrypted' => Crypt::encryptString($token),
                'expires_at' => now()->addMinutes(config('mtn.link_minutes')),
            ]);
            ksort($quantities);
            foreach ($quantities as $productId => $qty) {
                // Réservation atomique ; la vente définitive diminuera le stock physique.
                $updated = DB::table('products')->where('id', $productId)->where('is_active', true)
                    ->whereRaw('stock_available - reserved_stock >= ?', [$qty])
                    ->increment('reserved_stock', $qty, ['updated_at' => now()]);
                abort_unless($updated === 1, 422, "Stock insuffisant pour le produit $productId.");
                DB::table('payment_stock_reservations')->insert([
                    'payment_id' => $payment->id, 'product_id' => $productId,
                    'quantity' => $qty, 'status' => 'held', 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            $order->status = 'pending_payment';
            $order->save();
            return $payment;
        }, 3);
        return response()->json(['payment' => $this->describe($payment)])->header('Cache-Control', 'no-store');
    }

    public function current(Request $request)
    {
        $payment = Payments::where('provider', 'mtn')->where('is_simulated', true)->where('status', 'pending')
            ->whereHas('order', fn ($q) => $q->where('cashier_id', $request->user()->id))
            ->latest('id')->first();
        return response()->json(['payment' => $payment ? $this->describe($payment) : null])
            ->header('Cache-Control', 'no-store');
    }

    private function describe(Payments $payment): array
    {
        $token = Crypt::decryptString($payment->public_token_encrypted);
        $url = route('mtn.public.show', ['token' => $token]);
        $svg = (string) QrCode::size(300)->format('svg')->generate($url);
        return [
            'id' => $payment->id, 'order_id' => $payment->order_id,
            'amount' => $payment->amount, 'currency' => $payment->currency,
            'is_simulated' => true,
            'url' => $url, 'qr_image' => 'data:image/svg+xml;base64,' . base64_encode($svg),
            'status_url' => route('mtn.cashier.status', ['paymentId' => $payment->id]),
        ];
    }

    private function findByToken(string $token): Payments
    {
        abort_unless(strlen($token) === 64, 404);
        return Payments::where('provider', 'mtn')->where('is_simulated', true)
            ->where('public_token_hash', hash('sha256', $token))->firstOrFail();
    }

    public function show(string $token)
    {
        $payment = $this->findByToken($token);
        $cart = $payment->order;
        return response()->view('payments.mtn-mobile', compact('payment', 'cart', 'token'))
            ->header('Cache-Control', 'no-store')->header('Referrer-Policy', 'no-referrer');
    }

    public function submit(Request $request, string $token, MtnMomoService $mtn)
    {
        // Sandbox : choisir un scénario de test, jamais un numéro personnel.
        $data = $request->validate(['phone' => ['required', 'string', 'in:56733123453,46733123450']]);
        $payment = $this->findByToken($token);
        abort_unless($payment->status === 'pending', 409, 'Tentative terminée.');
        abort_if($payment->expires_at->isPast(), 410, 'Lien expiré.');
        $accessToken = $mtn->accessToken();
        // La soumission et l'expiration se disputent la même transition atomique.
        $claimed = Payments::whereKey($payment->id)->where('status', 'pending')
            ->whereNull('submitted_at')->where('expires_at', '>', now())
            ->update(['submitted_at' => now(), 'provider_reference' => $payment->reference]);
        abort_unless($claimed === 1, 409, 'Demande déjà envoyée ou lien expiré.');
        try {
            $mtn->requestToPay($payment, $data['phone'], $accessToken);
        } catch (\Throwable $e) {
            // Ne pas libérer le stock ni recommencer après un résultat incertain.
            return response()->json(['message' => 'Confirmation en attente. Le suivi continue automatiquement.'], 202);
        }
        return response()->json(['message' => 'Simulation envoyée. Aucun débit et aucune autorisation réelle sur téléphone.'], 202);
    }

    public function publicStatus(string $token, MtnPaymentSynchronizer $sync)
    {
        return $this->statusResponse($this->findByToken($token), $sync);
    }

    public function cashierStatus(Request $request, int $paymentId, MtnPaymentSynchronizer $sync)
    {
        $payment = Payments::where('provider', 'mtn')->where('is_simulated', true)->findOrFail($paymentId);
        abort_unless($payment->order->cashier_id == $request->user()->id, 404);
        return $this->statusResponse($payment, $sync);
    }

    private function statusResponse(Payments $payment, MtnPaymentSynchronizer $sync)
    {
        $unavailable = false;
        try {
            $payment = $sync->synchronize($payment->id);
        } catch (\Throwable $e) {
            // Réponse générique : ne pas exposer les en-têtes HTTP ni les données MTN.
            $payment->refresh();
            $unavailable = true;
        }
        return response()->json([
            'status' => $payment->status, 'order_id' => $payment->order_id, 'is_simulated' => true,
            'submitted' => $payment->submitted_at !== null,
            'needs_review' => $payment->needs_review, 'temporarily_unavailable' => $unavailable,
        ])->header('Cache-Control', 'no-store');
    }
}
