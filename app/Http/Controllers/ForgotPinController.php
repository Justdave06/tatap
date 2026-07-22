<?php

namespace App\Http\Controllers;

use App\Mail\PinResetOtp;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Inertia;
use Inertia\Response;

class ForgotPinController extends Controller
{
    public function showLinkRequestForm(): Response
    {
        return Inertia::render('auth/ForgotPin');
    }

    public function sendOtp(Request $request): RedirectResponse
    {
        if (RateLimiter::tooManyAttempts('forgot-pin:'.$request->ip(), 3)) {
            $seconds = RateLimiter::availableIn('forgot-pin:'.$request->ip());

            return back()->withErrors([
                'email' => "Too many attempts. Please try again in {$seconds} seconds.",
            ]);
        }

        $request->validate([
            'method' => 'required|in:email,mobile',
            'email' => 'required_unless:method,mobile|email',
            'mobile_number' => 'required_unless:method,email|string|max:20',
        ]);

        $user = $request->method === 'email'
            ? User::where('email', $request->email)->first()
            : User::where('mobile_number', $request->mobile_number)->first();

        if (! $user) {
            RateLimiter::hit('forgot-pin:'.$request->ip(), 60);

            return back()->with('status', 'If an account with that info exists, a verification code has been sent.');
        }

        $otp = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
        $token = Hash::make($otp);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            [
                'token' => $token,
                'created_at' => now(),
            ]
        );

        Cache::put("pin_reset_otp:{$user->email}", $otp, 600);

        RateLimiter::hit('forgot-pin:'.$request->ip(), 60);

        // For now, always send via email (no SMS provider yet)
        Mail::to($user->email)->send(new PinResetOtp($otp));

        $encryptedToken = encrypt($token);

        return redirect()->route('forgot.pin.reset', [
            'token' => $encryptedToken,
            'email' => $user->email,
        ]);
    }

    public function showResetForm(Request $request, string $token): Response
    {
        $email = $request->query('email');

        if (! $email) {
            return redirect()->route('forgot.pin.form');
        }

        $user = User::where('email', $email)->first();
        $contactInfo = $user ? ($user->mobile_number ?: $user->email) : $email;

        return Inertia::render('auth/ResetPin', [
            'email' => $email,
            'token' => $token,
            'contactInfo' => $contactInfo,
        ]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => 'required|email',
            'token' => 'required|string',
            'otp' => 'required|string|size:6',
            'pin' => ['required', 'string', 'size:4', 'digits:4'],
            'pin_confirmation' => 'required|same:pin',
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user) {
            return back()->withErrors(['email' => 'Invalid email address.']);
        }

        $storedToken = DB::table('password_reset_tokens')
            ->where('email', $request->email)
            ->first();

        if (! $storedToken || ! Hash::check($request->token, $storedToken->token)) {
            return back()->withErrors(['otp' => 'Invalid or expired verification code.']);
        }

        if (now()->diffInMinutes($storedToken->created_at) > 60) {
            DB::table('password_reset_tokens')->where('email', $request->email)->delete();

            return back()->withErrors(['otp' => 'Verification code has expired. Please request a new one.']);
        }

        $cachedOtp = Cache::get("pin_reset_otp:{$user->email}");

        if (! $cachedOtp || $cachedOtp !== $request->otp) {
            return back()->withErrors(['otp' => 'Invalid verification code.']);
        }

        $user->update(['password' => $request->pin]);

        DB::table('password_reset_tokens')->where('email', $request->email)->delete();
        Cache::forget("pin_reset_otp:{$user->email}");

        return redirect()->route('login')->with('status', 'Your PIN has been reset successfully. Please log in with your new PIN.');
    }
}
