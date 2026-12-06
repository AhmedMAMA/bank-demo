<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order_Items extends Model
{
    // Nom explicite, car la classe utilise un nom inhabituel.
    protected $table = 'order_items';

    // Chaque ligne appartient à une commande.
    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    // Chaque ligne référence un produit du catalogue.
    public function product()
    {
        return $this->belongsTo(Products::class, 'product_id');
    }

    // Récupérer toutes les lignes d'une commande.
    public static function current_items(int $orderId)
    {
        return static::where('order_id', $orderId)->get();
    }
}
