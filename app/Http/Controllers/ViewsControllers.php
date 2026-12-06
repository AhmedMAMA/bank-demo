<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Products;
use Illuminate\Http\Request;

class ViewsControllers extends Controller
{
    public function dashboard(Request $request)
    {
        // Vérifier le texte reçu dans l'URL.
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $search = trim($validated['search'] ?? '');

        // Afficher uniquement les produits actifs.
        $query = Products::where('is_active', true);

        // Filtrer par nom si une recherche est renseignée.
        if ($search !== '') {
            $query->where('nom', 'like', '%' . $search . '%');
        }

        $product = $query
            ->orderBy('nom')
            ->paginate(5)
            // Garder le filtre lors du changement de page.
            ->withQueryString();

        // Récupérer le panier du caissier connecté.
        // La recherche du catalogue ne modifie pas le panier.
        $cart = Order::where('cashier_id', $request->user()->id)
            ->where('status', 'pending_payment')->latest('id')->first()
            ?? Order::currentOrder($request->user()->id);

        $cartItems = $cart
            ? $cart->items()->orderBy('id')->get()
            : collect();

        return view('dashboard', compact(
            'product',
            'cart',
            'cartItems',
            'search'
        ));
    }
}
