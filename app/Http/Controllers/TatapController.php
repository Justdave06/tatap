<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

class TatapController extends Controller
{
    public function wallet(): Response
    {
        return Inertia::render('tatap/Wallet', [
            'user' => [
                'name' => 'Dave',
                'id' => 'TTP-4091',
                'balance' => 1250.00,
            ],
        ]);
    }

    public function scan(): Response
    {
        return Inertia::render('tatap/Scan', [
            'user' => [
                'name' => 'Dave',
                'id' => 'TTP-4091',
                'balance' => 1250.00,
            ],
        ]);
    }

    public function topUp(): Response
    {
        return Inertia::render('tatap/TopUp', [
            'user' => [
                'name' => 'Dave',
                'id' => 'TTP-4091',
                'balance' => 1250.00,
            ],
        ]);
    }

    public function history(): Response
    {
        return Inertia::render('tatap/History', [
            'user' => [
                'name' => 'Dave',
                'id' => 'TTP-4091',
                'balance' => 1250.00,
            ],
        ]);
    }

    public function profile(): Response
    {
        return Inertia::render('tatap/Profile', [
            'user' => [
                'name' => 'Dave',
                'id' => 'TTP-4091',
                'balance' => 1250.00,
            ],
        ]);
    }
}
