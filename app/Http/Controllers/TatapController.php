<?php

namespace App\Http\Controllers;

use App\Models\CardOrder;
use App\Models\TatapTransaction;
use App\Models\UserCard;
use App\Models\Wallet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class TatapController extends Controller
{
    private function currentWalletData(): array
    {
        $user = Auth::user();

        if (! $user) {
            return [
                'name' => 'Guest',
                'id' => '',
                'balance' => 0,
            ];
        }

        $wallet = $user->wallet;

        if (! $wallet) {
            $tatapId = 'TTP-'.strtoupper(substr(uniqid(), -4)).rand(100, 999);
            $wallet = Wallet::create([
                'user_id' => $user->id,
                'tatap_id' => $tatapId,
                'balance' => 0,
            ]);
        }

        return [
            'name' => $user->name,
            'id' => $wallet->tatap_id,
            'balance' => (float) $wallet->balance,
        ];
    }

    private function renderPage(string $page, array $extra = []): Response
    {
        return Inertia::render('tatap/'.$page, array_merge([
            'user' => $this->currentWalletData(),
            'gcash_qr_url' => asset(config('tatap.gcash_qr_path')),
            'gotyme_qr_url' => asset('images/GoTyme.jpg'),
            'maya_qr_url' => asset('images/Maya.jpg'),
        ], $extra));
    }

    public function wallet(): Response
    {
        return $this->renderPage('Wallet');
    }

    public function scan(): Response
    {
        return $this->renderPage('Scan');
    }

    public function topUp(): Response
    {
        return $this->renderPage('TopUp');
    }

    public function history(): Response
    {
        return $this->renderPage('History');
    }

    public function profile(): Response
    {
        $user = Auth::user();
        $latestOrder = CardOrder::where('user_id', $user->id)->latest()->first();

        $hasPendingOrder = false;
        $canOrder = true;
        $cooldownDaysLeft = 0;

        if ($latestOrder) {
            if (in_array($latestOrder->status, ['pending', 'confirmed', 'approved', 'packing', 'ready'])) {
                $hasPendingOrder = true;
                $canOrder = false;
            } elseif (in_array($latestOrder->status, ['delivered', 'rejected', 'cancelled'])) {
                $daysSince = $latestOrder->created_at->diffInDays(now());
                if ($daysSince < 7) {
                    $canOrder = false;
                    $cooldownDaysLeft = 7 - $daysSince;
                }
            }
        }

        $card = UserCard::where('user_id', $user->id)->latest()->first();

        return $this->renderPage('Profile', [
            'orderStatus' => [
                'hasPendingOrder' => $hasPendingOrder,
                'canOrder' => $canOrder,
                'cooldownDaysLeft' => $cooldownDaysLeft,
                'latestStatus' => $latestOrder?->status,
            ],
            'card' => $card ? [
                'id' => $card->id,
                'card_number' => $card->card_number,
                'status' => $card->status,
                'blocked_at' => $card->blocked_at?->toISOString(),
                'block_reason' => $card->block_reason,
                'disable_requested_at' => $card->disable_requested_at?->toISOString(),
            ] : null,
        ]);
    }

    public function orderCard(): Response
    {
        return $this->renderPage('OrderCard');
    }

    public function myOrders(): Response
    {
        $user = Auth::user();
        $orders = CardOrder::where('user_id', $user->id)
            ->latest()
            ->get()
            ->map(fn ($o) => [
                'id' => $o->id,
                'amount' => (float) $o->amount,
                'payment_method' => $o->payment_method,
                'delivery_type' => $o->shipping_address === 'Pickup at store' ? 'pickup' : 'ship',
                'status' => $o->status,
                'rejection_reason' => $o->rejection_reason,
                'date' => $o->created_at->toISOString(),
                'approved_at' => $o->approved_at?->toISOString(),
            ]);

        return $this->renderPage('MyOrders', [
            'orders' => $orders,
        ]);
    }

    public function cards(): Response
    {
        $user = Auth::user();
        $cards = UserCard::where('user_id', $user->id)->latest()->get()->map(fn ($c) => [
            'id' => $c->id,
            'card_number' => $c->card_number,
            'status' => $c->status,
            'blocked_at' => $c->blocked_at?->toISOString(),
            'block_reason' => $c->block_reason,
            'created_at' => $c->created_at->toISOString(),
        ]);

        return $this->renderPage('CardsManagement', [
            'cards' => $cards,
        ]);
    }

    public function blockCard(Request $request): JsonResponse
    {
        $request->validate([
            'card_id' => 'required|integer|exists:user_cards,id',
            'reason' => 'nullable|string|max:500',
        ]);

        $card = UserCard::where('id', $request->card_id)
            ->where('user_id', Auth::id())
            ->first();

        if (! $card) {
            return response()->json(['error' => 'Card not found'], 404);
        }

        if ($card->status !== 'active') {
            return response()->json(['error' => 'Card is not active'], 422);
        }

        $card->block($request->reason);

        return response()->json([
            'success' => true,
            'message' => 'Card has been blocked',
            'card' => [
                'id' => $card->id,
                'card_number' => $card->card_number,
                'status' => $card->status,
                'blocked_at' => $card->blocked_at?->toISOString(),
                'block_reason' => $card->block_reason,
            ],
        ]);
    }

    public function disableCard(Request $request): JsonResponse
    {
        $request->validate([
            'card_id' => 'required|integer|exists:user_cards,id',
            'reason' => 'nullable|string|max:500',
        ]);

        $card = UserCard::where('id', $request->card_id)
            ->where('user_id', Auth::id())
            ->first();

        if (! $card) {
            return response()->json(['error' => 'Card not found'], 404);
        }

        if ($card->status !== 'active') {
            return response()->json(['error' => 'Card is not active'], 422);
        }

        $card->requestDisable($request->reason);

        return response()->json([
            'success' => true,
            'message' => 'Disable request submitted. Waiting for admin approval.',
            'card' => [
                'id' => $card->id,
                'card_number' => $card->card_number,
                'status' => $card->status,
                'blocked_at' => $card->blocked_at?->toISOString(),
                'block_reason' => $card->block_reason,
                'disable_requested_at' => $card->disable_requested_at?->toISOString(),
            ],
        ]);
    }

    public function activateCard(Request $request): JsonResponse
    {
        $request->validate([
            'card_id' => 'required|integer|exists:user_cards,id',
        ]);

        $card = UserCard::where('id', $request->card_id)
            ->where('user_id', Auth::id())
            ->first();

        if (! $card) {
            return response()->json(['error' => 'Card not found'], 404);
        }

        if (! in_array($card->status, ['blocked', 'disabled'])) {
            return response()->json(['error' => 'Card is not blocked or disabled'], 422);
        }

        $card->activate();

        return response()->json([
            'success' => true,
            'message' => 'Card has been reactivated',
            'card' => [
                'id' => $card->id,
                'card_number' => $card->card_number,
                'status' => $card->status,
                'blocked_at' => null,
                'block_reason' => null,
            ],
        ]);
    }

    public function adminCashIn(): Response
    {
        $pendingCashIns = TatapTransaction::where('type', 'topup')
            ->where('status', 'pending')
            ->with('payer.user')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn ($tx) => [
                'id' => $tx->id,
                'user_name' => $tx->payer->user->name,
                'user_tatap_id' => $tx->payer->tatap_id,
                'amount' => (float) $tx->amount,
                'channel' => $tx->channel,
                'reference' => $tx->reference,
                'date' => $tx->created_at->toISOString(),
            ]);

        $approvedCashIns = TatapTransaction::where('type', 'topup')
            ->where('status', 'completed')
            ->with('payer.user')
            ->orderByDesc('created_at')
            ->limit(20)
            ->get()
            ->map(fn ($tx) => [
                'id' => $tx->id,
                'user_name' => $tx->payer->user->name,
                'user_tatap_id' => $tx->payer->tatap_id,
                'amount' => (float) $tx->amount,
                'channel' => $tx->channel,
                'reference' => $tx->reference,
                'date' => $tx->created_at->toISOString(),
            ]);

        return Inertia::render('tatap/AdminCashIn', [
            'user' => $this->currentWalletData(),
            'pendingCashIns' => $pendingCashIns,
            'approvedCashIns' => $approvedCashIns,
            'gcash_qr_url' => asset(config('tatap.gcash_qr_path')),
        ]);
    }
}
