<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Symfony\Component\HttpFoundation\Response;

class PinLoginController extends Controller
{
    public function login(Request $request): RedirectResponse
    {
        $throttleKey = $request->cookie('tatap_device_id') ?: $request->ip();

        if (RateLimiter::tooManyAttempts('pin-login:'.$throttleKey, 5)) {
            $seconds = RateLimiter::availableIn('pin-login:'.$throttleKey);

            return back()->withErrors([
                'password' => "Too many attempts. Please try again in {$seconds} seconds.",
            ]);
        }

        $request->validate([
            'password' => ['required', 'string', 'size:4', 'digits:4'],
        ]);

        $userId = $this->resolveUserIdFromCookie($request);

        if (! $userId) {
            return back()->withErrors([
                'password' => 'Incorrect Pin',
            ]);
        }

        $user = User::find($userId);

        if (! $user) {
            return back()->withErrors([
                'password' => 'Incorrect Pin',
            ]);
        }

        if (! Hash::check($request->password, $user->password)) {
            RateLimiter::hit('pin-login:'.$throttleKey, 60);

            return back()->withErrors([
                'password' => 'Incorrect Pin',
            ])->withInput(['pin_error' => true]);
        }

        RateLimiter::clear('pin-login:'.$throttleKey);

        Log::info('PinLoginController: login successful for user '.$user->id);

        Auth::login($user);

        Log::info('PinLoginController: Auth::login completed, about to redirect');

        return app(LoginResponseContract::class)->toResponse($request);
    }

    public function user(Request $request): JsonResponse
    {
        $userId = $this->resolveUserIdFromCookie($request);

        if (! $userId) {
            return response()->json(['user' => null]);
        }

        $user = User::find($userId);

        if (! $user) {
            return response()->json(['user' => null]);
        }

        return response()->json([
            'user' => [
                'name' => $user->name,
                'email' => $user->email,
                'initial' => strtoupper(substr($user->name, 0, 1)),
            ],
        ]);
    }

    private function resolveUserIdFromCookie(Request $request): ?int
    {
        $encrypted = $request->cookie('tatap_device_id');

        if (! $encrypted) {
            return null;
        }

        try {
            $userId = (int) Crypt::decryptString($encrypted);

            return $userId > 0 ? $userId : null;
        } catch (\Exception) {
            return null;
        }
    }
}
