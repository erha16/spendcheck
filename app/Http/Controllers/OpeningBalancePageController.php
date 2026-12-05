<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProposeOpeningBalanceRequest;
use App\Http\Requests\ReviewOpeningBalanceRequest;
use App\Models\CashAccount;
use App\Models\OpeningBalanceRequest;
use App\Services\OpeningBalanceService;
use DateTimeImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OpeningBalancePageController extends Controller
{
    public function index(): View
    {
        Gate::authorize('cashflow.view');

        return view('opening-balances.index', [
            'accounts' => CashAccount::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
            'requests' => OpeningBalanceRequest::query()
                ->with(['cashAccount:id,name', 'proposer:id,name', 'reviewer:id,name'])
                ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
                ->orderByDesc('proposed_at')
                ->paginate(20),
        ]);
    }

    public function store(ProposeOpeningBalanceRequest $request, OpeningBalanceService $openingBalanceService): RedirectResponse
    {
        $validated = $request->validated();
        $cashAccount = CashAccount::query()->findOrFail($validated['cash_account_id']);

        $openingBalanceService->propose(
            $cashAccount,
            $validated['amount'],
            new DateTimeImmutable($validated['effective_at']),
            $validated['reason'],
            $request->user(),
        );

        return redirect()
            ->route('opening-balances.index')
            ->with('status', 'Usulan saldo awal telah diajukan untuk diperiksa.');
    }

    public function review(ReviewOpeningBalanceRequest $request, OpeningBalanceRequest $openingBalanceRequest, OpeningBalanceService $openingBalanceService): RedirectResponse
    {
        $validated = $request->validated();

        $openingBalanceService->review(
            $openingBalanceRequest,
            $request->user(),
            $validated['decision'],
            $validated['review_notes'] ?? null,
        );

        $message = $validated['decision'] === 'approved'
            ? 'Usulan disetujui dan saldo awal tercatat pada ledger.'
            : 'Usulan saldo awal ditolak.';

        return redirect()
            ->route('opening-balances.index')
            ->with('status', $message);
    }
}
