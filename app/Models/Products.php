<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Products extends Model
{
    protected $table = 'products';

    protected $casts = [
        'is_active' => 'boolean',
        'price_unit' => 'integer',
        'stock_available' => 'decimal:3',
    ];

    // Toutes les lignes de commande associées au produit.
    public function orderItems()
    {
        return $this->hasMany(Order_Items::class, 'product_id');
    }

    // Catalogue complet sous forme de tableau.
    public function products(): array
    {
        return static::all()->toArray();
    }

    // Recherche exacte sur le nom.
    public function searchByName(string $name): array
    {
        return static::where('nom', $name)->get()->toArray();
    }

    // Produits actifs disposant de stock.
    public function available(): array
    {
        return static::where('is_active', true)
            ->where('stock_available', '>', 0)
            ->get()
            ->toArray();
    }
}
