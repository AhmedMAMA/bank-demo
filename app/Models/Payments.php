<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payments extends Model
{
    protected $table = 'payments';

    // Autoriser seulement les attributs gérés par notre application.
    protected $fillable = [
        'order_id', 'reference', 'method', 'channel', 'provider',
        'provider_reference', 'amount', 'currency', 'status',
        'cash_received_amount', 'change_amount', 'paid_at',
        'public_token_hash', 'expires_at', 'submitted_at',
        'is_simulated', 'provider_amount', 'provider_currency',
        'public_token_encrypted', 'inventory_finalized_at', 'needs_review',
    ];

    protected $hidden = ['public_token_hash', 'public_token_encrypted'];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'is_simulated' => 'boolean',
            'provider_amount' => 'decimal:2',
            'expires_at' => 'datetime',
            'submitted_at' => 'datetime',
            'paid_at' => 'datetime',
            'inventory_finalized_at' => 'datetime',
            'needs_review' => 'boolean',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
