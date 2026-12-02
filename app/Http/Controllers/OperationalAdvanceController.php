<?php

namespace App\Http\Controllers;

use App\Http\Requests\ApproveOperationalAdvanceRequest;
use App\Http\Requests\CancelOperationalAdvanceRequest;
use App\Http\Requests\CorrectOperationalAdvancePayoutRequest;
use App\Http\Requests\DisburseOperationalAdvanceRequest;
use App\Http\Requests\ReviewOperationalAdvanceRequest;
use App\Http\Requests\SaveOperationalAdvanceRequest;
use App\Models\Activity;
use App\Models\AdvanceAttachment;
use App\Models\AuditLog;
use App\Models\CashAccount;
use App\Models\Category;
use App\Models\OperationalAdvance;
use App\Models\OperationalAdvanceStatus;
use App\Models\User;
use App\Services\AdvanceSettlementWorkflow;
use App\Services\OperationalAdvanceDisbursementService;
use App\Services\OperationalAdvanceWorkflow;
use Brick\Math\BigDecimal;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OperationalAdvanceController extends Controller
{
    public function index(Request $request, AdvanceSettlementWorkflow $settlementWorkflow): View
    {
        $user = $request->user();
        Gate::authorize($user->can('operational_advances.view') ? 'operational_advances.view' : 'operational_advances.view_own');

        $filters = $request->validate([
            'status' => ['nullable', 'string', Rule::in(array_map(fn (OperationalAdvanceStatus $status): string => $status->value, OperationalAdvanceStatus::cases()))],
            'search' => ['nullable', 'string', 'max:120'],
            'person_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'activity_id' => ['nullable', 'integer', 'exists:activities,id'],
            'period_from' => ['nullable', 'date'],
            'period_to' => ['nullable', 'date', 'after_or_equal:period_from'],
        ]);

        $advances = OperationalAdvance::query()
            ->visibleTo($user)
            ->with(['requester:id,name', 'responsibleUser:id,name', 'plannedCashAccount:id,name', 'activity:id,name'])
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['person_user_id'] ?? null, fn (Builder $query, int $personId) => $query->where(function (Builder $query) use ($personId): void {
                $query->where('requester_user_id', $personId)->orWhere('responsible_user_id', $personId);
            }))
            ->when($filters['activity_id'] ?? null, fn (Builder $query, int $activityId) => $query->where('activity_id', $activityId))
            ->when($filters['period_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['period_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '<=', $date))
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query->where(function (Builder $query) use ($search): void {
                $query->where('number', 'like', '%'.$search.'%')->orWhere('purpose', 'like', '%'.$search.'%');
            }))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $summaries = $settlementWorkflow->summaries($advances->getCollection());
        $now = now()->toImmutable();
        $advances->getCollection()->transform(function (OperationalAdvance $advance) use ($summaries, $now): OperationalAdvance {
            $summary = $summaries[$advance->id];
            $hasOutstanding = BigDecimal::of($summary['return_outstanding'])->plus($summary['reimbursement_outstanding'])->isGreaterThan('0');
            $overdueDays = $hasOutstanding ? $advance->overdueDaysAt($now) : 0;
            $advance->setAttribute('reconciliation_summary', $summary);
            $advance->setAttribute('overdue_days', $overdueDays);

            return $advance;
        });

        $people = $user->can('operational_advances.report')
            ? User::query()->where('is_active', true)->orderBy('name')->get(['id', 'name'])
            : collect([$user]);
        $activities = Activity::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);

        return view('operational-advances.index', [
            'advances' => $advances,
            'filters' => $filters,
            'statuses' => OperationalAdvanceStatus::cases(),
            'people' => $people,
            'activities' => $activities,
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('operational_advances.create');

        return view('operational-advances.form', $this->formData($request->user()) + [
            'advance' => new OperationalAdvance,
            'isEditing' => false,
        ]);
    }

    public function store(SaveOperationalAdvanceRequest $request, OperationalAdvanceWorkflow $workflow): RedirectResponse
    {
        $advance = $workflow->create($request->user(), $request->validated());

        return redirect()->route('operational-advances.show', $advance)->with('status', 'Draft bon operasional berhasil dibuat.');
    }

    public function show(Request $request, OperationalAdvance $operationalAdvance, AdvanceSettlementWorkflow $settlementWorkflow): View
    {
        $this->authorizeView($request->user(), $operationalAdvance);
        $operationalAdvance->load([
            'requester:id,name', 'responsibleUser:id,name', 'creator:id,name', 'approver:id,name',
            'plannedCashAccount:id,name', 'activity:id,name', 'attachments.uploader:id,name',
            'payoutTransaction.sourceCashAccount:id,name', 'payoutTransaction.poster:id,name',
            'settlements.submitter:id,name', 'settlements.reviewer:id,name',
            'settlements.items.submitter:id,name', 'settlements.items.reviewer:id,name',
            'settlements.items.category:id,name', 'settlements.items.subcategory:id,name', 'settlements.items.activity:id,name',
            'settlements.items.replacesItem', 'settlements.items.replacement',
            'settlements.items.attachments.uploader:id,name',
            'settlements.items.adjustments.creator:id,name', 'settlements.items.adjustments.reviewer:id,name',
            'settlements.items.adjustments.category:id,name', 'settlements.items.adjustments.subcategory:id,name',
            'settlements.items.adjustments.activity:id,name',
        ]);
        $canSubmitSettlement = in_array($operationalAdvance->status, [
            OperationalAdvanceStatus::Disbursed->value,
            OperationalAdvanceStatus::PartiallyAccounted->value,
            OperationalAdvanceStatus::ReturnDue->value,
            OperationalAdvanceStatus::ReimbursementDue->value,
        ], true) && (($operationalAdvance->responsible_user_id === $request->user()->id
            && $request->user()->can('operational_advances.submit'))
            || ($request->user()->hasRole('keuangan_sarpras') && $request->user()->can('operational_advances.settle')));
        $canReviewSettlements = $request->user()->hasRole('keuangan_sarpras')
            && $request->user()->can('operational_advances.settle')
            && ! $operationalAdvance->isParticipant($request->user());
        $canDisburse = $operationalAdvance->status === OperationalAdvanceStatus::Approved->value
            && $request->user()->can('operational_advances.disburse')
            && $request->user()->can('transactions.post')
            && ! $operationalAdvance->isParticipant($request->user())
            && $operationalAdvance->disbursed_at === null
            && ! $operationalAdvance->payoutTransaction;
        $canCorrectPayout = $operationalAdvance->status === OperationalAdvanceStatus::Disbursed->value
            && $request->user()->hasRole('keuangan_sarpras')
            && $request->user()->can('transactions.correct')
            && $request->user()->can('transactions.post')
            && $request->user()->can('operational_advances.disburse')
            && ! $operationalAdvance->isParticipant($request->user())
            && $operationalAdvance->payoutTransaction !== null;
        $auditLogs = AuditLog::query()->with('user')->where('subject_type', $operationalAdvance->getMorphClass())
            ->where('subject_id', $operationalAdvance->id)->latest('created_at')->get();
        $settlementSummary = $settlementWorkflow->summary($operationalAdvance);
        $isFinance = $request->user()->hasRole('keuangan_sarpras') && ! $operationalAdvance->isParticipant($request->user());
        $canSubmitReturn = (int) $operationalAdvance->responsible_user_id === (int) $request->user()->id
            && $request->user()->can('operational_advances.submit')
            && in_array($operationalAdvance->status, [
                OperationalAdvanceStatus::Disbursed->value,
                OperationalAdvanceStatus::PartiallyAccounted->value,
                OperationalAdvanceStatus::SettlementInReview->value,
                OperationalAdvanceStatus::ReturnDue->value,
                OperationalAdvanceStatus::ReimbursementDue->value,
            ], true)
            && BigDecimal::of($settlementSummary['return_outstanding'])->isGreaterThan('0');
        $canReceiveReturn = $isFinance && $request->user()->can('operational_advances.return')
            && $request->user()->can('transactions.post');
        $canPayReimbursement = $isFinance && $request->user()->can('operational_advances.reimburse')
            && $request->user()->can('transactions.post')
            && BigDecimal::of($settlementSummary['reimbursement_outstanding'])->isGreaterThan('0');
        $canCorrectCashEvents = $isFinance && $request->user()->can('transactions.correct')
            && $request->user()->can('transactions.post')
            && ($request->user()->can('operational_advances.return') || $request->user()->can('operational_advances.reimburse'));
        $operationalAdvance->load('transactions.creator:id,name', 'transactions.reviewer:id,name', 'transactions.poster:id,name',
            'transactions.sourceCashAccount:id,name', 'transactions.destinationCashAccount:id,name', 'transactions.movements');
        $disbursementCashAccounts = collect();
        if ($canDisburse || $canCorrectPayout || $canReceiveReturn || $canPayReimbursement || $canCorrectCashEvents) {
            $accountBalances = DB::table('cash_movements')
                ->select('cash_account_id')
                ->selectRaw("SUM(CASE WHEN direction = 'in' THEN amount ELSE -amount END) as ledger_balance")
                ->groupBy('cash_account_id');
            $disbursementCashAccounts = CashAccount::query()
                ->leftJoinSub($accountBalances, 'account_balances', 'account_balances.cash_account_id', '=', 'cash_accounts.id')
                ->where('cash_accounts.is_active', true)
                ->select('cash_accounts.id', 'cash_accounts.name', 'cash_accounts.type', 'cash_accounts.is_active')
                ->selectRaw('COALESCE(account_balances.ledger_balance, 0) as display_balance')
                ->orderBy('cash_accounts.name')
                ->get();
        }

        return view('operational-advances.show', [
            'advance' => $operationalAdvance,
            'auditLogs' => $auditLogs,
            'settlementSummary' => $settlementSummary,
            'canSubmitSettlement' => $canSubmitSettlement,
            'canReviewSettlements' => $canReviewSettlements,
            'canSubmitSettlementRevision' => $request->user()->can('operational_advances.submit')
                && $operationalAdvance->responsible_user_id === $request->user()->id,
            'canRequestSettlementAdjustment' => ($request->user()->can('operational_advances.submit')
                    && $operationalAdvance->responsible_user_id === $request->user()->id)
                || ($request->user()->hasRole('keuangan_sarpras') && $request->user()->can('operational_advances.settle')),
            'settlementCategories' => Category::query()->where('is_active', true)
                ->with(['subcategories' => fn ($query) => $query->where('is_active', true)])
                ->orderBy('name')->get(),
            'settlementActivities' => Activity::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'canDisburse' => $canDisburse,
            'canSubmitReturn' => $canSubmitReturn,
            'canReceiveReturn' => $canReceiveReturn,
            'canPayReimbursement' => $canPayReimbursement,
            'canCorrectCashEvents' => $canCorrectCashEvents,
            'cashEventTransactions' => $operationalAdvance->transactions->whereIn('type', ['advance_return', 'advance_repay'])->sortByDesc('created_at'),
            'cashEventSubmissionKey' => (string) Str::uuid7(),
            'cashEventPaymentKey' => (string) Str::uuid7(),
            'canCorrectPayout' => $canCorrectPayout,
            'disbursementCashAccounts' => $disbursementCashAccounts,
            'canEdit' => in_array($operationalAdvance->status, ['draft', 'revision_requested'], true)
                && ($request->user()->can('operational_advances.manage_all') || $operationalAdvance->isParticipant($request->user())),
            'canReview' => $operationalAdvance->status === OperationalAdvanceStatus::Submitted->value
                && $request->user()->can('operational_advances.review')
                && ! $operationalAdvance->isParticipant($request->user()),
            'canCancel' => in_array($operationalAdvance->status, ['draft', 'revision_requested', 'approved'], true)
                && ($request->user()->can('operational_advances.cancel')
                    || ($request->user()->can('operational_advances.cancel_own') && $operationalAdvance->isParticipant($request->user()))),
        ]);
    }

    public function edit(Request $request, OperationalAdvance $operationalAdvance): View
    {
        $this->authorizeView($request->user(), $operationalAdvance);
        abort_unless(in_array($operationalAdvance->status, ['draft', 'revision_requested'], true)
            && ($request->user()->can('operational_advances.manage_all') || $operationalAdvance->isParticipant($request->user())), 404);

        return view('operational-advances.form', $this->formData($request->user()) + [
            'advance' => $operationalAdvance->load('attachments'),
            'isEditing' => true,
        ]);
    }

    public function update(SaveOperationalAdvanceRequest $request, OperationalAdvance $operationalAdvance, OperationalAdvanceWorkflow $workflow): RedirectResponse
    {
        $advance = $workflow->update($operationalAdvance, $request->user(), $request->validated());

        return redirect()->route('operational-advances.show', $advance)->with('status', 'Draft bon operasional berhasil diperbarui.');
    }

    public function submit(Request $request, OperationalAdvance $operationalAdvance, OperationalAdvanceWorkflow $workflow): RedirectResponse
    {
        Gate::authorize('operational_advances.submit');
        $advance = $workflow->submit($operationalAdvance, $request->user());

        return redirect()->route('operational-advances.show', $advance)->with('status', 'Bon berhasil diajukan untuk pemeriksaan.');
    }

    public function review(ReviewOperationalAdvanceRequest $request, OperationalAdvance $operationalAdvance, OperationalAdvanceWorkflow $workflow): RedirectResponse
    {
        $advance = $workflow->review($operationalAdvance, $request->user(), $request->validated('decision'), $request->validated('reason'));

        return redirect()->route('operational-advances.show', $advance)->with('status', 'Keputusan pemeriksaan berhasil dicatat.');
    }

    public function approve(ApproveOperationalAdvanceRequest $request, OperationalAdvance $operationalAdvance, OperationalAdvanceWorkflow $workflow): RedirectResponse
    {
        $advance = $workflow->approve($operationalAdvance, $request->user(), $request->validated('approved_amount'));

        return redirect()->route('operational-advances.show', $advance)->with('status', 'Pengajuan bon disetujui. Pencairan belum dilakukan.');
    }

    public function cancel(CancelOperationalAdvanceRequest $request, OperationalAdvance $operationalAdvance, OperationalAdvanceWorkflow $workflow): RedirectResponse
    {
        $advance = $workflow->cancel($operationalAdvance, $request->user(), $request->validated('reason'));

        return redirect()->route('operational-advances.show', $advance)->with('status', 'Bon operasional dibatalkan sebelum pencairan.');
    }

    public function disburse(
        DisburseOperationalAdvanceRequest $request,
        OperationalAdvance $operationalAdvance,
        OperationalAdvanceDisbursementService $disbursementService,
    ): RedirectResponse {
        $values = $request->validated();
        $disbursementService->disburse(
            $operationalAdvance,
            $request->user(),
            (int) $values['cash_account_id'],
            $values['occurred_at'],
            $request->boolean('allow_negative'),
            $values['override_reason'] ?? null,
        );

        return redirect()->route('operational-advances.show', $operationalAdvance)
            ->with('status', 'Bon berhasil dicairkan.');
    }

    public function correctPayout(
        CorrectOperationalAdvancePayoutRequest $request,
        OperationalAdvance $operationalAdvance,
        OperationalAdvanceDisbursementService $disbursementService,
    ): RedirectResponse {
        $payout = $operationalAdvance->payoutTransaction;
        abort_unless($payout !== null, 404);

        $values = $request->validated();
        $disbursementService->correctPayout(
            $payout,
            $request->user(),
            (int) $values['cash_account_id'],
            $values['occurred_at'],
            $values['correction_reason'],
            $request->boolean('allow_negative'),
            $values['override_reason'] ?? null,
        );

        return redirect()->route('operational-advances.show', $operationalAdvance)
            ->with('status', 'Perbaikan pencairan bon berhasil disimpan.');
    }

    public function attachment(Request $request, OperationalAdvance $operationalAdvance, AdvanceAttachment $attachment, string $mode = 'download'): Response|StreamedResponse
    {
        $this->authorizeView($request->user(), $operationalAdvance);
        abort_unless($attachment->operational_advance_id === $operationalAdvance->id, 404);

        $storage = Storage::disk($attachment->disk);
        abort_unless($storage->exists($attachment->path), 404);
        $disposition = $mode === 'preview' && in_array($attachment->mime_type, ['image/jpeg', 'image/png', 'application/pdf'], true)
            ? 'inline'
            : 'attachment';

        return $storage->response($attachment->path, $attachment->original_name, [
            'Content-Type' => $attachment->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ], $disposition);
    }

    private function authorizeView(User $user, OperationalAdvance $advance): void
    {
        if ($user->can('operational_advances.view')) {
            Gate::authorize('operational_advances.view');

            return;
        }

        Gate::authorize('operational_advances.view_own');
        abort_unless($advance->isParticipant($user), 404);
    }

    /** @return array<string, mixed> */
    private function formData(User $user): array
    {
        return [
            'users' => $user->hasRole('keuangan_sarpras') ? User::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']) : collect(),
            'cashAccounts' => $user->hasRole('keuangan_sarpras')
                ? CashAccount::query()->where('is_active', true)->orderBy('name')->get(['id', 'name'])
                : collect(),
            'activities' => Activity::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ];
    }
}
