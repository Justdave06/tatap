<?php

namespace App\Http\Controllers;

use App\Models\TatapTransaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class AdminCashInController extends Controller
{
    public function list(): JsonResponse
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

        return response()->json($pendingCashIns);
    }

    public function approve(int $id): JsonResponse
    {
        $transaction = TatapTransaction::findOrFail($id);

        if ($transaction->status !== 'pending') {
            return response()->json(['error' => 'Transaction is not pending'], 422);
        }

        DB::transaction(function () use ($transaction) {
            $transaction->status = 'completed';
            $transaction->save();

            $transaction->payer->increment('balance', $transaction->amount);
        });

        return response()->json(['success' => true, 'message' => 'Cash-in approved']);
    }

    public function reject(int $id): JsonResponse
    {
        $transaction = TatapTransaction::findOrFail($id);

        if ($transaction->status !== 'pending') {
            return response()->json(['error' => 'Transaction is not pending'], 422);
        }

        $transaction->status = 'failed';
        $transaction->save();

        return response()->json(['success' => true, 'message' => 'Cash-in rejected']);
    }
}
