<?php

namespace App\Http\Controllers;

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

    private function renderPage(string $page): Response
    {
        return Inertia::render('tatap/'.$page, [
            'user' => $this->currentWalletData(),
        ]);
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
}
