<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Wallet extends Model
{
    protected $fillable = ['user_id', 'tatap_id', 'balance'];

    protected $casts = [
        'balance' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function debit(float $amount): bool
    {
        if ($this->balance < $amount) {
            return false;
        }
        $this->decrement('balance', $amount);

        return true;
    }

    public function credit(float $amount): void
    {
        $this->increment('balance', $amount);
    }

    public static function findByTatapId(string $tatapId): ?self
    {
        return static::where('tatap_id', $tatapId)->first();
    }
}
