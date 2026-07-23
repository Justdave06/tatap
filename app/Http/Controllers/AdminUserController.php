<?php

namespace App\Http\Controllers;

use App\Models\CardOrder;
use App\Models\CashInRequest;
use App\Models\TatapTransaction;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminUserController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->input('search');

        $query = User::with('wallet')->latest();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->paginate(10)->through(fn ($u) => [
            'id' => $u->id,
            'name' => $u->name,
            'email' => $u->email,
            'tatap_id' => $u->wallet?->tatap_id,
            'balance' => (float) ($u->wallet?->balance ?? 0),
            'is_admin' => (bool) $u->is_admin,
            'account_status' => $u->account_status ?? 'active',
            'is_blocked' => (bool) ($u->is_blocked ?? false),
            'created_at' => $u->created_at->toISOString(),
        ]);

        return Inertia::render('admin/UserDirectory/Index', [
            'users' => $users,
        ]);
    }

    public function toggleAdmin(int $id): RedirectResponse
    {
        $user = User::findOrFail($id);
        $user->is_admin = ! $user->is_admin;
        $user->save();

        return redirect()->back()->with('toast', [
            'type' => 'success',
            'message' => $user->is_admin
                ? "{$user->name} is now an admin"
                : "Admin rights removed from {$user->name}",
        ]);
    }

    public function block(int $id): RedirectResponse
    {
        $user = User::findOrFail($id);
        $user->is_blocked = true;
        $user->account_status = 'blocked';
        $user->save();

        return redirect()->back()->with('toast', [
            'type' => 'success',
            'message' => "{$user->name} has been blocked",
        ]);
    }

    public function unblock(int $id): RedirectResponse
    {
        $user = User::findOrFail($id);
        $user->is_blocked = false;
        $user->account_status = 'active';
        $user->save();

        return redirect()->back()->with('toast', [
            'type' => 'success',
            'message' => "{$user->name} has been unblocked",
        ]);
    }

    public function hold(int $id): RedirectResponse
    {
        $user = User::findOrFail($id);
        $user->account_status = 'on_hold';
        $user->save();

        return redirect()->back()->with('toast', [
            'type' => 'success',
            'message' => "{$user->name} has been put on hold",
        ]);
    }

    public function release(int $id): RedirectResponse
    {
        $user = User::findOrFail($id);
        $user->account_status = 'active';
        $user->save();

        return redirect()->back()->with('toast', [
            'type' => 'success',
            'message' => "{$user->name} has been released from hold",
        ]);
    }

    public function destroy(int $id): RedirectResponse
    {
        $user = User::findOrFail($id);
        $name = $user->name;

        $wallet = Wallet::where('user_id', $user->id)->first();
        if ($wallet) {
            TatapTransaction::where('payer_wallet_id', $wallet->id)
                ->orWhere('payee_wallet_id', $wallet->id)
                ->delete();
            $wallet->delete();
        }

        CardOrder::where('user_id', $user->id)->delete();
        CashInRequest::where('user_id', $user->id)->delete();
        $user->delete();

        return redirect()->back()->with('toast', [
            'type' => 'success',
            'message' => "{$name} has been deleted",
        ]);
    }
}
