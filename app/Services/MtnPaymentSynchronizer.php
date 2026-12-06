<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payments;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class MtnPaymentSynchronizer
{
    public function __construct(private MtnMomoService $mtn) {}

    public function synchronize(int $id): Payments
    {
        // Évite des appels MTN concurrents depuis le téléphone, la caisse et la tâche.
        $lock = Cache::lock("mtn-payment-sync-$id", 90);
        if (! $lock->get()) return Payments::findOrFail($id);
        try {
            $payment = Payments::where('provider', 'mtn')->where('is_simulated', true)->findOrFail($id);
            if ($payment->status !== 'pending') return $payment;
            if (! $payment->submitted_at) {
                if ($payment->expires_at->isPast()) $this->finalize($id, 'expired');
            } elseif (! Cache::has("mtn-status-cooldown-$id")) {
                Cache::put("mtn-status-cooldown-$id", true, 5);
                $remote = $this->mtn->status($payment->reference);
                if ($remote !== null) {
                    $amount = (string) ($remote['amount'] ?? '');
                    // XOF : comparaison exacte sans virgule flottante ; 100 et 100.00 sont équivalents.
                    $validAmount = preg_match('/^([0-9]+)(?:\.0+)?$/D', $amount, $parts)
                        && (ltrim($parts[1], '0') ?: '0') === (string) (int) $payment->provider_amount;
                    if (! $validAmount || ($remote['currency'] ?? '') !== $payment->provider_currency
                        || ($remote['externalId'] ?? '') !== $payment->reference) {
                        Payments::whereKey($id)->update(['needs_review' => true]);
                        return $payment->refresh(); // Jamais valider un résultat incohérent.
                    }
                    $status = match ($remote['status'] ?? '') {
                        'SUCCESSFUL' => 'succeeded',
                        'FAILED' => 'failed',
                        default => null,
                    };
                    if ($status) $this->finalize($id, $status);
                }
            }
            return Payments::findOrFail($id);
        } finally {
            $lock->release();
        }
    }

    private function finalize(int $id, string $status): void
    {
        try {
            $this->applyFinalState($id, $status);
        } catch (\Throwable $e) {
            // La transaction a été annulée ; conserver la tentative pour réconciliation.
            Payments::whereKey($id)->where('status', 'pending')->update(['needs_review' => true]);
            throw $e;
        }
    }

    private function applyFinalState(int $id, string $status): void
    {
        // Paiement, commande et stock sont modifiés dans la même transaction.
        DB::transaction(function () use ($id, $status) {
            $initial = Payments::findOrFail($id);
            $owner = Order::findOrFail($initial->order_id);
            User::whereKey($owner->cashier_id)->lockForUpdate()->firstOrFail();
            $order = Order::whereKey($owner->id)->lockForUpdate()->firstOrFail();
            $payment = Payments::whereKey($id)->lockForUpdate()->firstOrFail();
            if ($payment->status !== 'pending') return; // Idempotence : aucun deuxième mouvement.
            if ($status === 'expired' && ($payment->submitted_at || $payment->expires_at->isFuture())) return;
            if (! $payment->is_simulated || $order->status !== 'pending_payment'
                || $payment->inventory_finalized_at || $payment->amount !== (int) $order->total_amount
                || $payment->currency !== $order->currency) {
                throw new RuntimeException('Paiement à réconcilier : état local incohérent.');
            }
            $reservations = DB::table('payment_stock_reservations')
                ->where('payment_id', $id)->orderBy('product_id')->lockForUpdate()->get();
            if ($reservations->isEmpty()) throw new RuntimeException('Réservations manquantes.');
            foreach ($reservations as $reservation) {
                if ($reservation->status !== 'held') throw new RuntimeException('Réservation déjà traitée.');
                $query = DB::table('products')->where('id', $reservation->product_id)
                    ->where('reserved_stock', '>=', $reservation->quantity);

                $changes = [
                    'reserved_stock' => DB::raw('reserved_stock - ' . (int) $reservation->quantity),
                    'updated_at' => now(),
                ];
                // Démo : libérer la réservation sans diminuer le stock physique.
                if ($query->update($changes) !== 1) throw new RuntimeException('Stock incohérent : réconciliation nécessaire.');
            }
            DB::table('payment_stock_reservations')->where('payment_id', $id)->update([
                'status' => 'released', 'updated_at' => now(),
            ]);
            $payment->status = $status;
            $payment->needs_review = false;
            $payment->paid_at = $status === 'succeeded' ? now() : null;
            $payment->inventory_finalized_at = now();
            $payment->save();
            if ($status === 'succeeded') {
                // Terminer la commande de démonstration ; conserver toutes ses lignes.
                // Le marqueur empêche de la confondre avec une vraie vente encaissée.
                $order->is_simulated = true;
                $order->status = 'paid';
                $order->paid_at = $payment->paid_at;
            } else {
                // Échec ou expiration : conserver le panier pour réessayer.
                $order->status = 'draft';
                $order->paid_at = null;
            }
            $order->save();
        }, 3);
    }
}
