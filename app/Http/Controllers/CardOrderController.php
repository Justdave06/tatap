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

        $approved = CardOrder::whereIn('status', ['approved', 'rejected'])
            ->with('user')
            ->latest()
            ->limit(20)
            ->get()
            ->map(fn ($o) => $this->formatOrder($o));

        return Inertia::render('admin/CardOrders', [
            'pending' => $pending,
            'history' => $approved,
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

        $order->status = 'approved';
        $order->approved_at = now();
        $order->save();

        return redirect()->back()->with('toast', [
            'type' => 'success',
            'message' => 'Card order approved',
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
