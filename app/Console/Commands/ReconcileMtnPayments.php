<?php

namespace App\Console\Commands;

use App\Models\Payments;
use App\Services\MtnPaymentSynchronizer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ReconcileMtnPayments extends Command
{
    protected $signature = 'payments:reconcile-mtn';
    protected $description = 'Confirmer automatiquement les paiements MTN et finaliser leur stock';

    public function handle(MtnPaymentSynchronizer $sync): int
    {
        Payments::where('provider', 'mtn')->where('is_simulated', true)->where('status', 'pending')->orderBy('id')
            ->chunkById(50, function ($payments) use ($sync) {
                foreach ($payments as $payment) {
                    try {
                        $sync->synchronize($payment->id);
                    } catch (\Throwable $e) {
                        // Référence locale uniquement ; pas de numéro, jeton ou corps HTTP dans les logs.
                        Log::warning('Suivi MTN non terminé', ['payment_id' => $payment->id]);
                    }
                }
            });
        return self::SUCCESS;
    }
}
