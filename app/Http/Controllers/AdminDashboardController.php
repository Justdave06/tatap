<?php

namespace App\Http\Controllers;

use App\Models\CardOrder;
use App\Models\CashInRequest;
use App\Models\Report;
use App\Models\User;
use App\Models\UserCard;
use App\Models\Wallet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminDashboardController extends Controller
{
    public function index(): Response
    {
        $totalWalletBalance = (float) Wallet::sum('balance');
        $totalUsers = User::count();

        $latestReport = Report::latest('period')->first();
        $netWorthFromFees = $latestReport
            ? (float) $latestReport->net_worth
            : round($totalWalletBalance * 0.02, 2);

        $currentPeriod = now()->format('Y-m');
        $currentReport = Report::where('period', $currentPeriod)->first();

        $users = User::where('created_at', '>=', now()->subMonths(12))->get(['created_at']);
        $usersPerMonth = $users
            ->groupBy(fn ($u) => $u->created_at->format('Y-m'))
            ->map(fn ($group) => $group->count())
            ->sortKeys()
            ->map(fn ($count, $month) => ['month' => $month, 'count' => $count])
            ->values();

        return Inertia::render('admin/Dashboard', [
            'stats' => [
                'total_users' => $totalUsers,
                'blocked_users' => User::where('is_blocked', true)->count(),
                'pending_cash_ins' => CashInRequest::where('status', 'pending')->count(),
                'total_wallet_balance' => $totalWalletBalance,
                'net_worth_fees' => $netWorthFromFees,
            ],
            'users_per_month' => $usersPerMonth,
            'latest_report' => $latestReport ? [
                'period' => $latestReport->period,
                'generated_at' => $latestReport->generated_at->toISOString(),
            ] : null,
            'current_period_generated' => $currentReport ? true : false,
        ]);
    }

    public function generateReport(): JsonResponse
    {
        $period = now()->format('Y-m');
        $totalWalletBalance = (float) Wallet::sum('balance');
        $totalUsers = User::count();
        $newNetWorth = round($totalWalletBalance * 0.02, 2);

        $existing = Report::where('period', $period)->first();

        if ($existing && $newNetWorth < (float) $existing->net_worth) {
            return response()->json([
                'success' => false,
                'message' => 'Net worth for this period cannot decrease. Current stored: ₱' . number_format((float) $existing->net_worth, 2),
            ], 422);
        }

        $report = Report::updateOrCreate(
            ['period' => $period],
            [
                'total_wallet_balance' => $totalWalletBalance,
                'net_worth' => $newNetWorth,
                'total_users' => $totalUsers,
                'generated_at' => now(),
            ]
        );

        return response()->json([
            'success' => true,
            'report' => [
                'period' => $report->period,
                'total_wallet_balance' => (float) $report->total_wallet_balance,
                'net_worth' => (float) $report->net_worth,
                'total_users' => $report->total_users,
                'generated_at' => $report->generated_at->toISOString(),
            ],
        ]);
    }

    public function counts(): JsonResponse
    {
        return response()->json([
            'pending_card_orders' => CardOrder::whereIn('status', ['pending', 'confirmed'])->count(),
            'pending_cash_ins' => CashInRequest::where('status', 'pending')->count(),
            'pending_disable_requests' => UserCard::where('status', 'disable_requested')->count(),
        ]);
    }

    public function reports(): Response
    {
        $all = Report::latest('period')->get()->map(fn ($r) => [
            'period' => $r->period,
            'total_wallet_balance' => (float) $r->total_wallet_balance,
            'net_worth' => (float) $r->net_worth,
            'total_users' => $r->total_users,
            'generated_at' => $r->generated_at->toISOString(),
        ]);

        $currentPeriod = now()->format('Y-m');
        $currentReport = Report::where('period', $currentPeriod)->first();

        $cashInByMonth = CashInRequest::where('status', 'approved')
            ->with('user', 'wallet')
            ->get()
            ->groupBy(fn ($c) => $c->created_at->format('Y-m'))
            ->map(fn ($items) => $items
                ->groupBy('user_id')
                ->map(fn ($userItems) => [
                    'user_id' => $userItems->first()->user_id,
                    'tatap_id' => optional($userItems->first()->wallet)->tatap_id ?? '',
                    'name' => $userItems->first()->user->name,
                    'total_cash_in' => round((float) $userItems->sum('amount'), 2),
                    'net_worth' => round((float) $userItems->sum('amount') * 0.02, 2),
                ])
                ->values()
                ->toArray()
            );

        return Inertia::render('admin/Reports', [
            'reports' => $all,
            'cash_in_by_month' => $cashInByMonth,
            'current_period' => $currentPeriod,
            'current_period_generated' => $currentReport ? true : false,
        ]);
    }

    public function printReport(string $period)
    {
        $report = Report::where('period', $period)->firstOrFail();

        return view('print-report', [
            'report' => $report,
            'period' => $report->period,
            'total_wallet_balance' => number_format((float) $report->total_wallet_balance, 2),
            'net_worth' => number_format((float) $report->net_worth, 2),
            'total_users' => $report->total_users,
            'generated_at' => $report->generated_at->format('F d, Y \a\t h:i A'),
        ]);
    }
}
