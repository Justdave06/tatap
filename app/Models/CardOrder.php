<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CardOrder extends Model
{
    protected $table = 'card_orders';

    protected $fillable = [
        'user_id',
        'full_name',
        'shipping_address',
        'phone',
        'payment_method',
        'receipt_path',
        'amount',
        'status',
        'rejection_reason',
        'approved_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'approved_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
