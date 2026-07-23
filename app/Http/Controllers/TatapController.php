<?php

namespace App\Http\Controllers;

use App\Models\CardOrder;
use App\Models\TatapTransaction;
use App\Models\Wallet;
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
        return $this->renderPage('Profile');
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
