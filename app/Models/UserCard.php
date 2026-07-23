<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserCard extends Model
{
    protected $table = 'user_cards';

    protected $fillable = [
        'user_id',
        'card_number',
        'status',
        'blocked_at',
        'block_reason',
        'disable_requested_at',
    ];

    protected $casts = [
        'blocked_at' => 'datetime',
        'disable_requested_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function block(string $reason = null): void
    {
        $this->status = 'blocked';
        $this->blocked_at = now();
        $this->block_reason = $reason;
        $this->save();
    }

    public function disable(string $reason = null): void
    {
        $this->status = 'disabled';
        $this->blocked_at = now();
        $this->block_reason = $reason;
        $this->save();
    }

    public function activate(): void
    {
        $this->status = 'active';
        $this->blocked_at = null;
        $this->block_reason = null;
        $this->disable_requested_at = null;
        $this->save();
    }

    public function requestDisable(string $reason = null): void
    {
        $this->status = 'disable_requested';
        $this->block_reason = $reason;
        $this->disable_requested_at = now();
        $this->save();
    }

    public function approveDisable(): void
    {
        $this->status = 'disabled';
        $this->blocked_at = now();
        $this->save();
    }

    public function rejectDisable(): void
    {
        $this->status = 'active';
        $this->block_reason = null;
        $this->disable_requested_at = null;
        $this->save();
    }
}
