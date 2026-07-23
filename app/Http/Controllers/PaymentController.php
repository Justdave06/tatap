<?php

namespace App\Http\Controllers;

use App\Actions\VerifyPin;
use App\Models\CardOrder;
use App\Models\CashInRequest;
use App\Models\TatapTransaction;
use App\Models\Wallet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;

class PaymentController extends Controller
{
    private const PIN_THRESHOLD_AMOUNT = 100;

    private const SCAN_ATTEMPT_LIMIT = 3;

    private const SCAN_ATTEMPT_TTL = 60;

    public function wallet(string $tatapId): JsonResponse
    {
        $wallet = Wallet::where('tatap_id', $tatapId)->with('user')->first();

        if (! $wallet) {
            return response()->json(['error' => 'Wallet not found'], 404);
        }

        return response()->json([
            'tatap_id' => $wallet->tatap_id,
            'name' => $wallet->user->name,
            'balance' => (float) $wallet->balance,
        ]);
    }

    public function pay(Request $request): JsonResponse
    {
        $request->validate([
            'customer_tatap_id' => 'required|string',
            'merchant_tatap_id' => 'required|string',
            'amount' => 'required|numeric|min:0.01',
            'pin' => 'nullable|string|size:4',
        ]);

        $customerTatapId = $request->customer_tatap_id;
        $merchantTatapId = $request->merchant_tatap_id;
        $amount = round((float) $request->amount, 2);
        $pin = $request->input('pin');

        if ($customerTatapId === $merchantTatapId) {
            return response()->json(['error' => 'Cannot pay yourself'], 422);
        }

        $customerWallet = Wallet::where('tatap_id', $customerTatapId)->with('user')->first();
        if (! $customerWallet) {
            return response()->json(['error' => 'Customer wallet not found'], 404);
        }

        $requiresPin = $this->shouldRequirePin($customerTatapId, $amount);

        Log::debug('PaymentController@pay', [
            'customer_tatap_id' => $customerTatapId,
            'amount' => $amount,
            'requires_pin' => $requiresPin,
            'pin_provided' => ! is_null($pin),
            'pin_length' => strlen($pin ?? ''),
        ]);

        if ($requiresPin && ! $pin) {
            $reason = $amount > self::PIN_THRESHOLD_AMOUNT ? 'amount_exceeded' : 'frequent_scans';

            return response()->json([
                'requires_pin' => true,
                'reason' => $reason,
            ], 428);
        }

        if ($requiresPin && $pin) {
            $verifyPin = new VerifyPin;

            if (! $verifyPin->verify($customerWallet->user, $pin)) {
                Log::warning('PaymentController@pay - Invalid PIN', [
                    'user_id' => $customerWallet->user->id,
                    'pin_length' => strlen($pin),
                ]);

                return response()->json(['error' => 'Invalid PIN'], 401);
            }

            Log::info('PaymentController@pay - PIN verified successfully', [
                'user_id' => $customerWallet->user->id,
            ]);
        }

        $this->incrementScanAttempts($customerTatapId);

        $result = DB::transaction(function () use ($customerTatapId, $merchantTatapId, $amount) {
            $customerWallet = Wallet::where('tatap_id', $customerTatapId)->lockForUpdate()->first();
            if (! $customerWallet) {
                return ['error' => 'Customer wallet not found', 'status' => 404];
            }

            if ((float) $customerWallet->balance < $amount) {
                return ['error' => 'Insufficient funds', 'status' => 422];
            }

            $merchantWallet = Wallet::where('tatap_id', $merchantTatapId)->lockForUpdate()->first();
            if (! $merchantWallet) {
                return ['error' => 'Merchant wallet not found', 'status' => 404];
            }

            $customerWallet->decrement('balance', $amount);
            $merchantWallet->increment('balance', $amount);

            $reference = 'TATAP-'.date('Ymd').'-'.strtoupper(substr(uniqid(), -6));

            TatapTransaction::create([
                'payer_wallet_id' => $customerWallet->id,
                'payee_wallet_id' => $merchantWallet->id,
                'amount' => $amount,
                'type' => 'payment',
                'reference' => $reference,
                'status' => 'completed',
            ]);

            return [
                'success' => true,
                'customer_balance' => (float) $customerWallet->fresh()->balance,
                'merchant_balance' => (float) $merchantWallet->fresh()->balance,
                'reference' => $reference,
            ];
        });

        if (isset($result['error'])) {
            return response()->json(['error' => $result['error']], $result['status']);
        }

        return response()->json($result);
    }

    public function verifyPin(Request $request): JsonResponse
    {
        if (RateLimiter::tooManyAttempts('verify-pin:'.$request->ip(), 5)) {
            return response()->json(['error' => 'Too many attempts. Please try again later.'], 429);
        }

        RateLimiter::hit('verify-pin:'.$request->ip(), 60);

        $request->validate([
            'tatap_id' => 'required|string',
            'pin' => 'required|string|size:4',
        ]);

        $wallet = Wallet::where('tatap_id', $request->tatap_id)->with('user')->first();
        if (! $wallet) {
            return response()->json(['error' => 'Wallet not found'], 404);
        }

        $verifyPin = new VerifyPin;
        $valid = $verifyPin->verify($wallet->user, $request->pin);

        return response()->json(['valid' => $valid]);
    }

    public function topUp(Request $request): JsonResponse
    {
        $request->validate([
            'tatap_id' => 'required|string',
            'amount' => 'required|numeric|min:0.01',
            'channel' => 'nullable|string',
            'receipt' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $wallet = Wallet::where('tatap_id', $request->tatap_id)->first();
        if (! $wallet) {
            return response()->json(['error' => 'Wallet not found'], 404);
        }

        $amount = round((float) $request->amount, 2);
        $receiptPath = null;

        if ($request->hasFile('receipt')) {
            $receiptPath = $request->file('receipt')->store('receipts', 'public');
        }

        $cashIn = CashInRequest::create([
            'user_id' => $wallet->user_id,
            'wallet_id' => $wallet->id,
            'amount' => $amount,
            'channel' => $request->channel,
            'receipt_path' => $receiptPath,
            'status' => 'pending',
        ]);

        return response()->json([
            'success' => true,
            'id' => $cashIn->id,
            'message' => 'Cash-in request submitted for approval',
        ]);
    }

    public function transactions(Request $request, string $tatapId): JsonResponse
    {
        $wallet = Wallet::where('tatap_id', $tatapId)->first();
        if (! $wallet) {
            return response()->json(['error' => 'Wallet not found'], 404);
        }

        $transactions = TatapTransaction::where('payer_wallet_id', $wallet->id)
            ->orWhere('payee_wallet_id', $wallet->id)
            ->with(['payer.user', 'payee.user'])
            ->orderByDesc('created_at')
            ->limit(50)
            ->get()
            ->map(function ($tx) use ($wallet) {
                $isPayer = $tx->payer_wallet_id === $wallet->id;

                return [
                    'id' => $tx->id,
                    'type' => $tx->type,
                    'amount' => (float) $tx->amount,
                    'is_outgoing' => $isPayer && $tx->type === 'payment',
                    'is_incoming' => ! $isPayer && $tx->type === 'payment',
                    'reference' => $tx->reference,
                    'status' => $tx->status,
                    'date' => $tx->created_at->toISOString(),
                ];
            });

        return response()->json($transactions);
    }

    public function orderCard(Request $request): JsonResponse
    {
        $request->validate([
            'full_name' => 'required|string|max:255',
            'shipping_address' => 'required|string|max:1000',
            'phone' => 'required|string|max:20',
            'payment_method' => 'required|string|in:gcash,gotyme,maya,tatap_wallet,pickup_store',
            'receipt' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $user = $request->user();

        if (! $user) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        $hasPending = CardOrder::where('user_id', $user->id)
            ->whereIn('status', ['pending', 'confirmed', 'approved', 'packing', 'ready'])
            ->exists();

        if ($hasPending) {
            return response()->json(['error' => 'You already have a pending card order. Please wait for it to be completed before ordering again.'], 422);
        }

        $lastOrder = CardOrder::where('user_id', $user->id)
            ->whereIn('status', ['delivered', 'rejected'])
            ->latest()
            ->first();

        if ($lastOrder && $lastOrder->created_at->diffInDays(now()) < 7) {
            $daysLeft = 7 - $lastOrder->created_at->diffInDays(now());
            return response()->json(['error' => "Please wait {$daysLeft} more day(s) before ordering a new card."], 422);
        }

        $paymentMethod = $request->payment_method;
        $wallet = null;

        if ($paymentMethod === 'tatap_wallet') {
            $wallet = $user->wallet;

            if (! $wallet) {
                return response()->json(['error' => 'Wallet not found'], 404);
            }

            if ((float) $wallet->balance < 350) {
                return response()->json(['error' => 'Insufficient balance'], 422);
            }

            $wallet->decrement('balance', 350);
        }

        $receiptPath = null;
        if ($request->hasFile('receipt')) {
            $receiptPath = $request->file('receipt')->store('card_receipts', 'public');
        }

        $status = $paymentMethod === 'tatap_wallet' ? 'approved' : 'pending';

        $order = CardOrder::create([
            'user_id' => $user->id,
            'full_name' => $request->full_name,
            'shipping_address' => $request->shipping_address,
            'phone' => $request->phone,
            'payment_method' => $paymentMethod,
            'receipt_path' => $receiptPath,
            'amount' => 350,
            'status' => $status,
            'approved_at' => $status === 'approved' ? now() : null,
        ]);

        $message = $paymentMethod === 'tatap_wallet'
            ? 'Card ordered successfully! ₱350 deducted from your wallet.'
            : 'Card order submitted for approval';

        return response()->json([
            'success' => true,
            'id' => $order->id,
            'balance' => $wallet?->fresh()->balance,
            'message' => $message,
        ]);
    }

    public function cashOut(Request $request): JsonResponse
    {
        $request->validate([
            'tatap_id' => 'required|string',
            'amount' => 'required|numeric|min:0.01',
        ]);

        $wallet = Wallet::where('tatap_id', $request->tatap_id)->lockForUpdate()->first();
        if (! $wallet) {
            return response()->json(['error' => 'Wallet not found'], 404);
        }

        $amount = round((float) $request->amount, 2);

        if ((float) $wallet->balance < $amount) {
            return response()->json(['error' => 'Insufficient funds'], 422);
        }

        $wallet->decrement('balance', $amount);

        $reference = 'CASHOUT-'.date('Ymd').'-'.strtoupper(substr(uniqid(), -6));

        TatapTransaction::create([
            'payer_wallet_id' => $wallet->id,
            'payee_wallet_id' => $wallet->id,
            'amount' => $amount,
            'type' => 'cashout',
            'reference' => $reference,
            'status' => 'completed',
        ]);

        return response()->json([
            'success' => true,
            'balance' => (float) $wallet->fresh()->balance,
            'reference' => $reference,
        ]);
    }

    private function shouldRequirePin(string $tatapId, float $amount): bool
    {
        if ($amount > self::PIN_THRESHOLD_AMOUNT) {
            return true;
        }

        $attempts = Cache::get("scan_attempts:{$tatapId}", 0);

        return $attempts >= self::SCAN_ATTEMPT_LIMIT;
    }

    private function incrementScanAttempts(string $tatapId): void
    {
        $key = "scan_attempts:{$tatapId}";
        $attempts = Cache::get($key, 0);
        Cache::put($key, $attempts + 1, self::SCAN_ATTEMPT_TTL);
    }
}
