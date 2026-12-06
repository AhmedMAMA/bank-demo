<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Order_Items;
use App\Models\Products;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    // Ajouter une unité au panier actuel.
    public function addProduct(Request $request, int $produitId)
    {
        $cashierId = $request->user()->id;

        $cart = DB::transaction(function () use ($cashierId, $produitId) {
            // Les ajouts et suppressions du caissier utilisent ce verrou.
            User::whereKey($cashierId)
                ->lockForUpdate()
                ->firstOrFail();

            abort_if(Order::where('cashier_id', $cashierId)
                ->where('status', 'pending_payment')->exists(), 409,
                'Un paiement est en attente. Consultez son résultat avant de modifier le panier.');

            $produit = Products::findOrFail($produitId);

            if (! $produit->is_active) {
                throw ValidationException::withMessages([
                    'product' => 'Ce produit est désactivé.',
                ]);
            }

            $cart = Order::currentOrder($cashierId);

            if ($cart === null) {
                $cart = Order::newOrder($cashierId);
            }

            // Réutiliser la ligne si le produit est déjà présent.
            $item = $cart->items()
                ->where('product_id', $produit->id)
                ->first();

            // Version actuelle : quantités entières.
            $quantity = $item
                ? (int) $item->quantity + 1
                : 1;

            if ($quantity > $produit->stock_available - $produit->reserved_stock) {
                throw ValidationException::withMessages([
                    'stock' => 'Stock insuffisant pour cette quantité.',
                ]);
            }

            if ($item === null) {
                $item = new Order_Items();

                $item->order_id = $cart->id;
                $item->product_id = $produit->id;

                // Conserver les informations appliquées à cette vente.
                $item->product_name = $produit->nom;
                $item->sale_unit = $produit->sale_unit;
                $item->unit_price_amount = $produit->price_unit;
            }

            $item->quantity = $quantity;

            $item->line_total_amount =
                $quantity * $item->unit_price_amount;

            $item->save();

            $cart->refreshTotal();

            return $cart;
        });

        return response()->json([
            'message' => 'Produit ajouté au panier.',
            'order_id' => $cart->id,
            'total_amount' => $cart->total_amount,
        ]);
    }

    // Retirer une ligne entière du panier.
    public function removeItem(Request $request, int $itemId)
    {
        $cashierId = $request->user()->id;

        DB::transaction(function () use ($cashierId, $itemId) {
            User::whereKey($cashierId)
                ->lockForUpdate()
                ->firstOrFail();

            // Interdire l'accès aux lignes des autres caissiers
            // et aux commandes qui ne sont plus des brouillons.
            $item = Order_Items::whereKey($itemId)
                ->whereHas('order', function ($query) use ($cashierId) {
                    $query->where('cashier_id', $cashierId)
                        ->where('status', 'draft');
                })
                ->firstOrFail();

            $cart = Order::whereKey($item->order_id)
                ->where('cashier_id', $cashierId)
                ->where('status', 'draft')
                ->lockForUpdate()
                ->firstOrFail();

            $item->delete();

            // Si la dernière ligne est supprimée, le total devient zéro.
            $cart->refreshTotal();
        });

        return response()->json([
            'message' => 'Article retiré du panier.',
        ]);
    }
}
