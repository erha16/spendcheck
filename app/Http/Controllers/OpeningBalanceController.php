<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProposeOpeningBalanceRequest;
use App\Http\Requests\ReviewOpeningBalanceRequest;
use App\Models\CashAccount;
use App\Models\OpeningBalanceRequest;
use App\Services\OpeningBalanceService;
use Illuminate\Http\JsonResponse;

class OpeningBalanceController extends Controller
{
    public function store(ProposeOpeningBalanceRequest $request, OpeningBalanceService $openingBalanceService): JsonResponse
    {
        $validated = $request->validated();
        $openingBalanceRequest = $openingBalanceService->propose(
            CashAccount::query()->findOrFail($validated['cash_account_id']),
            $validated['amount'],
            new \DateTimeImmutable($validated['effective_at']),
            $validated['reason'],
            $request->user(),
        );

        return response()->json(['data' => $this->openingBalanceResponse($openingBalanceRequest)], 201);
    }

    public function review(ReviewOpeningBalanceRequest $request, OpeningBalanceRequest $openingBalanceRequest, OpeningBalanceService $openingBalanceService): JsonResponse
    {
        $validated = $request->validated();
        $openingBalanceService->review($openingBalanceRequest, $request->user(), $validated['decision'], $validated['review_notes'] ?? null);

        return response()->json(['data' => $this->openingBalanceResponse($openingBalanceRequest->fresh('cashAccount'))]);
    }

    /** @return array{public_id: string, cash_account_name: string, amount: string, effective_at: string, reason: string, status: string, review_notes: ?string} */
    private function openingBalanceResponse(OpeningBalanceRequest $openingBalanceRequest): array
    {
        return [
            'public_id' => (string) $openingBalanceRequest->public_id,
            'cash_account_name' => (string) $openingBalanceRequest->cashAccount->name,
            'amount' => (string) $openingBalanceRequest->amount,
            'effective_at' => $openingBalanceRequest->effective_at->toISOString(),
            'reason' => (string) $openingBalanceRequest->reason,
            'status' => (string) $openingBalanceRequest->status,
            'review_notes' => $openingBalanceRequest->review_notes,
        ];
    }
}
