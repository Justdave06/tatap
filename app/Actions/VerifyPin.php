<?php

namespace App\Actions;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

class VerifyPin
{
    public function verify(User $user, string $pin): bool
    {
        return Hash::check($pin, $user->password);
    }
}
