<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TatapTransaction extends Model
{
    protected $table = 'tatap_transactions';

    protected $fillable = ['payer_wallet_id', 'payee_wallet_id', 'amount', 'type', 'reference', 'status', 'channel'];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    public function payer(): BelongsTo
    {
        return $this->belongsTo(Wallet::class, 'payer_wallet_id');
    }

    public function payee(): BelongsTo
    {
        return $this->belongsTo(Wallet::class, 'payee_wallet_id');
    }
}
