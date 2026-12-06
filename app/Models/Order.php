<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Order extends Model
{
    // Une commande contient plusieurs lignes.
    public function items()
    {
        return $this->hasMany(Order_Items::class, 'order_id');
    }

    // Retrouver le panier brouillon du caissier.
    public static function currentOrder(int $cashierId)
    {
        return static::where('cashier_id', $cashierId)
            ->where('status', 'draft')
            ->first();
    }

    // Créer un panier vide.
    public static function newOrder(int $cashierId)
    {
        $order = new static();

        $order->reference = 'CMD-' . Str::uuid();
        $order->cashier_id = $cashierId;
        $order->currency = 'XOF';
        $order->status = 'draft';
        $order->total_amount = 0;

        $order->save();

        return $order;
    }

    // Recalculer le total à partir des lignes enregistrées.
    public function refreshTotal(): void
    {
        $this->total_amount = $this->items()
            ->sum('line_total_amount');

        $this->save();
    }
}
