<?php

namespace App\Http\Controllers;

use App\Models\CashInRequest;
use App\Models\TatapTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class CashInController extends Controller
{
    public function index(): Response
    {
        $pending = CashInRequest::where('status', 'pending')
            ->with('user')
            ->latest()
            ->get()
            ->map(fn ($r) => $this->formatRequest($r));

        $approved = CashInRequest::where('status', 'approved')
            ->with('user')
            ->latest()
            ->limit(20)
            ->get()
            ->map(fn ($r) => $this->formatRequest($r));

        return Inertia::render('admin/CashIn', [
            'pending' => $pending,
            'approved' => $approved,
        ]);
    }

    public function approve(int $id): RedirectResponse
    {
        $request = CashInRequest::findOrFail($id);

        if ($request->status !== 'pending') {
            return redirect()->back()->with('toast', [
                'type' => 'error',
                'message' => 'Request is not pending',
            ]);
        }

        DB::transaction(function () use ($request) {
            $request->status = 'approved';
            $request->approved_at = now();
            $request->save();

            $request->wallet->increment('balance', $request->amount);

            $reference = 'CASHIN-'.date('Ymd').'-'.strtoupper(substr(uniqid(), -6));

            TatapTransaction::create([
                'payer_wallet_id' => $request->wallet_id,
                'payee_wallet_id' => $request->wallet_id,
                'amount' => $request->amount,
                'type' => 'topup',
                'reference' => $reference,
                'channel' => $request->channel,
                'status' => 'completed',
            ]);
        });

        return redirect()->back()->with('toast', [
            'type' => 'success',
            'message' => 'Cash-in approved',
        ]);
    }

    public function reject(Request $httpRequest, int $id): RedirectResponse
    {
        $request = CashInRequest::findOrFail($id);

        if ($request->status !== 'pending') {
            return redirect()->back()->with('toast', [
                'type' => 'error',
                'message' => 'Request is not pending',
            ]);
        }

        $httpRequest->validate([
            'reason' => 'nullable|string|max:500',
        ]);

        $request->status = 'rejected';
        $request->rejection_reason = $httpRequest->input('reason');
        $request->save();

        return redirect()->back()->with('toast', [
            'type' => 'success',
            'message' => 'Cash-in rejected',
        ]);
    }

    private function formatRequest($r): array
    {
        return [
            'id' => $r->id,
            'user_name' => $r->user->name,
            'user_email' => $r->user->email,
            'amount' => (float) $r->amount,
            'channel' => $r->channel,
            'receipt_url' => $r->receipt_path ? Storage::url($r->receipt_path) : null,
            'status' => $r->status,
            'date' => $r->created_at->toISOString(),
        ];
    }
}
