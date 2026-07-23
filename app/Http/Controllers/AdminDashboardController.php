<?php

namespace App\Http\Controllers;

use App\Models\CardOrder;
use App\Models\CashInRequest;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class AdminDashboardController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/Dashboard', [
            'stats' => [
                'total_users' => User::count(),
                'blocked_users' => User::where('is_blocked', true)->count(),
                'pending_cash_ins' => CashInRequest::where('status', 'pending')->count(),
                'pending_card_orders' => CardOrder::where('status', 'pending')->count(),
            ],
            'recent_card_orders' => CardOrder::with('user')
                ->latest()
                ->limit(5)
                ->get()
                ->map(fn ($o) => [
                    'id' => $o->id,
                    'user_name' => $o->user->name,
                    'amount' => (float) $o->amount,
                    'status' => $o->status,
                    'date' => $o->created_at->toISOString(),
                ]),
        ]);
    }
}
