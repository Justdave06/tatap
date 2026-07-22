<?php

namespace App\Http\Responses;

use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Crypt;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Symfony\Component\HttpFoundation\Response;

class LoginResponse implements LoginResponseContract
{
    public function toResponse($request): Response
    {
        $userId = $request->user()->id;
        $encrypted = Crypt::encryptString((string) $userId);

        $secure = $request->secure();

        Cookie::queue(
            'tatap_device_id',
            $encrypted,
            60 * 24 * 365,
            '/',
            null,
            $secure,
            true,
            'lax',
            false
        );

        return redirect()->route('tatap.wallet');
    }
}
