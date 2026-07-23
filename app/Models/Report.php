<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Report extends Model
{
    protected $fillable = ['period', 'total_wallet_balance', 'net_worth', 'total_users', 'generated_at'];

    protected $casts = [
        'total_wallet_balance' => 'decimal:2',
        'net_worth' => 'decimal:2',
        'total_users' => 'integer',
        'generated_at' => 'datetime',
    ];
}
