<?php

namespace App\Http\Controllers;

use App\Models\CardOrder;
use App\Models\UserCard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CardOrderController extends Controller
{
    public function index(): Response
    {
        $pending = CardOrder::where('status', 'pending')
            ->with('user')
            ->latest()
            ->get()
            ->map(fn ($o) => $this->formatOrder($o));

        $active = CardOrder::whereIn('status', ['confirmed', 'approved', 'packing', 'ready'])
            ->with('user')
            ->latest()
            ->get()
            ->map(fn ($o) => $this->formatOrder($o));

        $history = CardOrder::whereIn('status', ['delivered', 'rejected', 'cancelled'])
            ->with('user')
            ->latest()
            ->limit(20)
            ->get()
            ->map(fn ($o) => $this->formatOrder($o));

        return Inertia::render('admin/CardOrders', [
            'pending' => $pending,
            'active' => $active,
            'history' => $history,
        ]);
    }

    public function approve(int $id): RedirectResponse
    {
        $order = CardOrder::findOrFail($id);

        if ($order->status !== 'pending') {
            return redirect()->back()->with('toast', [
                'type' => 'error',
                'message' => 'Order is not pending',
            ]);
        }

        $order->status = 'confirmed';
        $order->approved_at = now();
        $order->save();

        return redirect()->back()->with('toast', [
            'type' => 'success',
            'message' => 'Card order confirmed',
        ]);
    }

    public function reject(Request $request, int $id): RedirectResponse
    {
        $order = CardOrder::findOrFail($id);

        if ($order->status !== 'pending') {
            return redirect()->back()->with('toast', [
                'type' => 'error',
                'message' => 'Order is not pending',
            ]);
        }

        $request->validate([
            'reason' => 'nullable|string|max:500',
        ]);

        $order->status = 'rejected';
        $order->rejection_reason = $request->input('reason');
        $order->save();

        return redirect()->back()->with('toast', [
            'type' => 'success',
            'message' => 'Card order rejected',
        ]);
    }

    public function updateStatus(Request $request, int $id): RedirectResponse
    {
        $request->validate([
            'status' => 'required|string|in:confirmed,packing,ready,delivered,cancelled',
        ]);

        $order = CardOrder::findOrFail($id);

        if (! in_array($order->status, ['confirmed', 'approved', 'packing', 'ready'])) {
            return redirect()->back()->with('toast', [
                'type' => 'error',
                'message' => 'Order cannot be updated from current status',
            ]);
        }

        $order->status = $request->status;
        if ($request->status === 'cancelled') {
            $order->rejection_reason = $request->input('reason', 'Cancelled by admin');
        }
        $order->save();

        if ($request->status === 'delivered') {
            $existing = UserCard::where('user_id', $order->user_id)->first();
            if (! $existing) {
                $cardNumber = 'TTPC-'.strtoupper(substr(md5($order->id.$order->user_id), 0, 8)).'-'.rand(1000, 9999);
                UserCard::create([
                    'user_id' => $order->user_id,
                    'card_number' => $cardNumber,
                    'status' => 'active',
                ]);
            }
        }

        $label = match ($request->status) {
            'confirmed' => 'Order Confirmed',
            'packing' => 'Packing',
            'ready' => 'Ready for Delivery',
            'delivered' => 'Delivered',
            'cancelled' => 'Cancelled',
            default => ucfirst($request->status),
        };

        return redirect()->back()->with('toast', [
            'type' => 'success',
            'message' => "Card order {$label}",
        ]);
    }

    private function formatOrder($o): array
    {
        return [
            'id' => $o->id,
            'user_name' => $o->user->name,
            'user_email' => $o->user->email,
            'full_name' => $o->full_name,
            'shipping_address' => $o->shipping_address,
            'phone' => $o->phone,
            'payment_method' => $o->payment_method,
            'amount' => (float) $o->amount,
            'receipt_url' => $o->receipt_path ? url('storage/' . $o->receipt_path) : null,
            'status' => $o->status,
            'date' => $o->created_at->toISOString(),
        ];
    }

    public function cards(): Response
    {
        $cards = UserCard::with('user')
            ->latest()
            ->get()
            ->map(fn ($c) => [
                'id' => $c->id,
                'user_id' => $c->user_id,
                'user_name' => $c->user->name,
                'user_email' => $c->user->email,
                'card_number' => $c->card_number,
                'status' => $c->status,
                'blocked_at' => $c->blocked_at?->toISOString(),
                'block_reason' => $c->block_reason,
                'disable_requested_at' => $c->disable_requested_at?->toISOString(),
                'created_at' => $c->created_at->toISOString(),
            ]);

        return Inertia::render('admin/CardsManagement', [
            'cards' => $cards,
        ]);
    }

    public function blockCard(int $id, Request $request): JsonResponse
    {
        $card = UserCard::find($id);
        if (! $card) {
            return response()->json(['error' => 'Card not found'], 404);
        }
        if ($card->status !== 'active') {
            return response()->json(['error' => 'Card is not active'], 422);
        }

        $reason = $request->input('reason');
        $card->update([
            'status' => 'blocked',
            'blocked_at' => now(),
            'block_reason' => $reason ?: 'Blocked by admin',
        ]);

        return response()->json([
            'message' => 'Card blocked successfully',
            'card' => [
                'id' => $card->id,
                'card_number' => $card->card_number,
                'status' => $card->status,
                'blocked_at' => $card->blocked_at?->toISOString(),
                'block_reason' => $card->block_reason,
                'created_at' => $card->created_at->toISOString(),
            ],
        ]);
    }

    public function disableCard(int $id, Request $request): JsonResponse
    {
        $card = UserCard::find($id);
        if (! $card) {
            return response()->json(['error' => 'Card not found'], 404);
        }
        if ($card->status === 'disabled') {
            return response()->json(['error' => 'Card is already disabled'], 422);
        }

        $reason = $request->input('reason');
        $card->update([
            'status' => 'disabled',
            'blocked_at' => now(),
            'block_reason' => $reason ?: 'Disabled by admin',
        ]);

        return response()->json([
            'message' => 'Card disabled successfully',
            'card' => [
                'id' => $card->id,
                'card_number' => $card->card_number,
                'status' => $card->status,
                'blocked_at' => $card->blocked_at?->toISOString(),
                'block_reason' => $card->block_reason,
                'created_at' => $card->created_at->toISOString(),
            ],
        ]);
    }

    public function activateCard(int $id): JsonResponse
    {
        $card = UserCard::find($id);
        if (! $card) {
            return response()->json(['error' => 'Card not found'], 404);
        }
        if ($card->status === 'active') {
            return response()->json(['error' => 'Card is already active'], 422);
        }

        $card->activate();

        return response()->json([
            'message' => 'Card reactivated successfully',
            'card' => [
                'id' => $card->id,
                'card_number' => $card->card_number,
                'status' => $card->status,
                'blocked_at' => null,
                'block_reason' => null,
                'created_at' => $card->created_at->toISOString(),
            ],
        ]);
    }

    public function approveDisable(int $id): JsonResponse
    {
        $card = UserCard::find($id);
        if (! $card) {
            return response()->json(['error' => 'Card not found'], 404);
        }
        if ($card->status !== 'disable_requested') {
            return response()->json(['error' => 'No pending disable request'], 422);
        }

        $card->approveDisable();

        return response()->json([
            'message' => 'Disable request approved. Card is now disabled.',
            'card' => [
                'id' => $card->id,
                'card_number' => $card->card_number,
                'status' => $card->status,
                'blocked_at' => $card->blocked_at?->toISOString(),
                'block_reason' => $card->block_reason,
                'created_at' => $card->created_at->toISOString(),
            ],
        ]);
    }

    public function rejectDisable(int $id): JsonResponse
    {
        $card = UserCard::find($id);
        if (! $card) {
            return response()->json(['error' => 'Card not found'], 404);
        }
        if ($card->status !== 'disable_requested') {
            return response()->json(['error' => 'No pending disable request'], 422);
        }

        $card->rejectDisable();

        return response()->json([
            'message' => 'Disable request rejected. Card is active again.',
            'card' => [
                'id' => $card->id,
                'card_number' => $card->card_number,
                'status' => $card->status,
                'blocked_at' => null,
                'block_reason' => null,
                'created_at' => $card->created_at->toISOString(),
            ],
        ]);
    }
}
