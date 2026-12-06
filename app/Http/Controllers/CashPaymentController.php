<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Products;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CashPaymentController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'order_id' => ['required', 'integer'],
            'cash_get' => ['required', 'integer', 'min:1'],
        ]);

        $cashierId = $request->user()->id;

        $resultat = DB::transaction(function () use ($data, $cashierId) {
            // Même verrou que pour l'ajout et la suppression d'articles.
            User::whereKey($cashierId)
                ->lockForUpdate()
                ->firstOrFail();

            // Vérifier que la commande appartient au caissier.
            $cart = Order::whereKey($data['order_id'])
                ->where('cashier_id', $cashierId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($cart->status !== 'draft') {
                throw ValidationException::withMessages([
                    'order_id' => 'Cette commande a déjà été traitée.',
                ]);
            }

            $items = $cart->items()->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'order_id' => 'Le panier est vide.',
                ]);
            }

            // Recalculer le total côté serveur.
            $cart->refreshTotal();

            $montantRecu = (int) $data['cash_get'];
            $total = (int) $cart->total_amount;

            if ($montantRecu < $total) {
                throw ValidationException::withMessages([
                    'cash_get' => 'Le montant reçu est insuffisant.',
                ]);
            }

            // Regrouper les quantités par produit.
            // Cela couvre aussi d'éventuelles anciennes lignes en double.
            $quantities = [];

            foreach ($items as $item) {
                $quantity = (float) $item->quantity;

                if ($quantity <= 0 || floor($quantity) !== $quantity) {
                    throw ValidationException::withMessages([
                        'stock' => 'Cette version accepte les quantités entières uniquement.',
                    ]);
                }

                $productId = $item->product_id;

                $quantities[$productId] =
                    ($quantities[$productId] ?? 0) + (int) $quantity;
            }

            // Toujours traiter les produits dans le même ordre.
            ksort($quantities);

            foreach ($quantities as $productId => $quantity) {
                // Décrémentation conditionnelle :
                // le stock ne peut pas passer sous zéro.
                $updated = Products::whereKey($productId)
                    ->where('is_active', true)
                    ->whereRaw('stock_available - reserved_stock >= ?', [$quantity])
                    ->decrement('stock_available', $quantity);

                if ($updated !== 1) {
                    throw ValidationException::withMessages([
                        'stock' => "Le produit n° {$productId} est indisponible ou son stock est insuffisant.",
                    ]);
                }
            }

            $monnaie = $montantRecu - $total;
            $datePaiement = now();

            // Enregistrer l'encaissement.
            DB::table('payments')->insert([
                'order_id' => $cart->id,
                'reference' => 'PAY-' . Str::uuid(),
                'method' => 'cash',
                'channel' => 'cash_register',
                'amount' => $total,
                'currency' => $cart->currency,
                'status' => 'succeeded',
                'cash_received_amount' => $montantRecu,
                'change_amount' => $monnaie,
                'paid_at' => $datePaiement,
                'created_at' => $datePaiement,
                'updated_at' => $datePaiement,
            ]);

            // Le panier devient une vente payée.
            $cart->status = 'paid';
            $cart->paid_at = $datePaiement;
            $cart->save();

            return [
                'message' => 'Paiement en espèces enregistré.',
                'change_amount' => $monnaie,
                'currency' => $cart->currency,
            ];
        });

        return response()->json($resultat);
    }
}
