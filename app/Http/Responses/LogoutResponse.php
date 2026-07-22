<?php

namespace App\Http\Responses;

use Illuminate\Support\Facades\Cookie;
use Laravel\Fortify\Contracts\LogoutResponse as LogoutResponseContract;
use Symfony\Component\HttpFoundation\Response;

class LogoutResponse implements LogoutResponseContract
{
    public function toResponse($request): Response
    {
        Cookie::queue(Cookie::forget('tatap_device_id'));

        return redirect()->route('login');
    }
}
