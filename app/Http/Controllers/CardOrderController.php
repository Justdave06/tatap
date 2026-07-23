<?php

namespace App\Http\Controllers;

use App\Models\CardOrder;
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
}
