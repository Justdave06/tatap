<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    public function create(array $input): User
    {
        Validator::make($input, [
            ...$this->profileRules(),
            'mobile_number' => ['required', 'string', 'max:20'],
            'pin' => $this->pinRules(),
            'pin_confirmation' => ['required', 'same:pin'],
        ])->validate();

        return DB::transaction(function () use ($input) {
            $user = User::create([
                'name' => $input['name'],
                'email' => $input['email'],
                'mobile_number' => $input['mobile_number'],
                'password' => $input['pin'],
                'email_verified_at' => now(),
            ]);

            $tatapId = 'TTP-'.strtoupper(substr(uniqid(), -4)).rand(100, 999);

            Wallet::create([
                'user_id' => $user->id,
                'tatap_id' => $tatapId,
                'balance' => 0,
            ]);

            return $user;
        });
    }
}
