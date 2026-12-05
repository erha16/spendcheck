<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\CashAccount;
use App\Models\OperationalAdvance;
use App\Models\OperationalAdvanceStatus;
use App\Models\ReimbursementClaim;
use App\Models\ReimbursementClaimStatus;
use App\Models\Transaction;
use App\Models\User;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class FinancialReportService
{
    public function __construct(private AdvanceSettlementWorkflow $settlementWorkflow) {}

    public function canView(User $user): bool
    {
        $access = $this->access($user);

        return $access['cashflow'] || $access['transactions'] || $access['advances_all'] || $access['advances_own']
            || $access['reimbursements_all'] || $access['reimbursements_own'];
    }

    /** @param array{date_from: ?string, date_to: string, period?: 'all'} $period */
    public function dashboard(User $user, array $period): array
    {
        $access = $this->access($user);
        $cashflowVisible = $access['cashflow'];
        $transactionVisible = $access['transactions'];
        $advanceVisible = $access['advances_all'] || $access['advances_own'];
        $reimbursementVisible = $access['reimbursements_all'] || $access['reimbursements_own'];
        $taskInboxVisible = $this->hasDashboardTaskActions($access);

        $movementQuery = $cashflowVisible ? $this->cashMovementQuery($user, $period, false, $access) : null;
        $cashAccounts = $cashflowVisible ? $this->dashboardCashAccounts() : ['items' => collect(), 'total' => '0.00', 'remaining' => 0];
        $expenseTotal = ($transactionVisible || $advanceVisible || $reimbursementVisible)
            ? $this->money(DB::query()->fromSub($this->expenseQuery($user, $period, true, $access), 'expenses')->sum('amount'))
            : '0.00';
        $openAdvanceCount = $advanceVisible
            ? $this->advanceQuery($user, $access)->whereNotIn('status', [
                OperationalAdvanceStatus::Settled->value,
                OperationalAdvanceStatus::Cancelled->value,
                OperationalAdvanceStatus::Rejected->value,
            ])->count()
            : 0;

        return [
            'visibility' => [
                'cashflow' => $cashflowVisible,
                'transactions' => $transactionVisible,
                'advances' => $advanceVisible,
                'reimbursements' => $reimbursementVisible,
                'task_inbox' => $taskInboxVisible,
                'has_financial_data' => $cashflowVisible || $transactionVisible || $advanceVisible || $reimbursementVisible,
            ],
            'summary' => [
                'cash_in' => $movementQuery ? $this->money((clone $movementQuery)->where('direction', 'in')->sum('amount')) : '0.00',
                'cash_out' => $movementQuery ? $this->money((clone $movementQuery)->where('direction', 'out')->sum('amount')) : '0.00',
                'expense_total' => $expenseTotal,
                'open_advance_count' => $openAdvanceCount,
            ],
            'accounts' => $cashAccounts,
            'task_inbox' => $taskInboxVisible
                ? $this->dashboardTaskInbox($user, $access)
                : ['count' => 0, 'items' => []],
            'activities' => $this->dashboardActivityFeed($user, $period, $access),
            'analytics' => [
                'cash_chart' => $cashflowVisible ? $this->cashChart($user, $period, $access) : [],
                'expense_trend' => ($transactionVisible || $advanceVisible || $reimbursementVisible) ? $this->expenseTrend($user, $period, $access) : [],
            ],
        ];
    }

    /**
     * @return array{items: Collection<int, CashAccount>, total: string, remaining: int}
     */
    private function dashboardCashAccounts(): array
    {
        $balances = DB::table('cash_movements')
            ->select('cash_account_id')
            ->selectRaw("SUM(CASE WHEN direction = 'in' THEN amount ELSE -amount END) as ledger_balance")
            ->groupBy('cash_account_id');
        $total = $this->money(DB::query()->fromSub(clone $balances, 'account_balances')->sum('ledger_balance'));
        $accountCount = CashAccount::query()->where('is_active', true)->count();
        $items = CashAccount::query()
            ->where('cash_accounts.is_active', true)
            ->leftJoinSub($balances, 'account_balances', 'account_balances.cash_account_id', '=', 'cash_accounts.id')
            ->select('cash_accounts.*')
            ->selectRaw('COALESCE(account_balances.ledger_balance, 0) as ledger_balance')
            ->orderBy('cash_accounts.name')
            ->limit(4)
            ->get();

        return ['items' => $items, 'total' => $total, 'remaining' => max(0, $accountCount - $items->count())];
    }

    /**
     * @param  array{cashflow: bool, transactions: bool, advances_all: bool, advances_own: bool, petugas: bool, finance_role: bool, transaction_review: bool, transactions_post: bool, transaction_create_types: array<int, string>, advance_review: bool, advance_approve: bool, advance_submit: bool, advance_disburse: bool, advance_settle: bool, advance_return: bool, advance_reimburse: bool}  $access
     * @return array{count: int, items: array<int, array<string, mixed>>}
     */
    private function dashboardTaskInbox(User $user, array $access): array
    {
        $items = [];
        $transactionCount = 0;
        $reimbursementCount = 0;
        $transactionQuery = Transaction::query()->whereNull('operational_advance_id')
            ->whereIn('type', ['income', 'expense', 'transfer']);

        if ($access['transactions'] && ($access['transaction_review'] || $access['transaction_create_types'] !== [])) {
            $transactionQuery->where(function (EloquentBuilder $query) use ($user, $access): void {
                if ($access['transaction_review']) {
                    $query->where('status', 'submitted');
                }

                if ($access['transaction_create_types'] !== []) {
                    $query->orWhere(fn (EloquentBuilder $drafts) => $drafts
                        ->where('created_by', $user->id)
                        ->whereIn('status', ['draft', 'revision_requested'])
                        ->whereIn('type', $access['transaction_create_types']));
                }
            });
            $transactionCount = (clone $transactionQuery)->count();

            if ($access['transaction_review']) {
                $this->appendTransactionTasks($items, (clone $transactionQuery)
                    ->where('status', 'submitted')->with('creator:id,name')->latest('submitted_at')->limit(3), 'Periksa transaksi', 1);
            }

            if ($access['transaction_create_types'] !== []) {
                $this->appendTransactionTasks($items, Transaction::query()->whereNull('operational_advance_id')->whereIn('type', $access['transaction_create_types'])
                    ->where('created_by', $user->id)
                    ->whereIn('status', ['draft', 'revision_requested'])
                    ->whereIn('type', $access['transaction_create_types'])
                    ->with('creator:id,name')->latest('updated_at')->limit(3), 'Lanjutkan transaksi', 5);
            }
        }

        $advanceQuery = $this->dashboardAdvanceQuery($user, $access);
        $advanceTaskQuery = (clone $advanceQuery)->where(function (EloquentBuilder $query) use ($user, $access): void {
            $first = true;
            $add = static function (callable $constraint) use ($query, &$first): void {
                if ($first) {
                    $query->where($constraint);
                    $first = false;
                } else {
                    $query->orWhere($constraint);
                }
            };

            if ($access['advance_submit']) {
                $add(fn (EloquentBuilder $drafts) => $drafts
                    ->whereIn('status', ['draft', 'revision_requested'])
                    ->where(fn (EloquentBuilder $participants) => $participants
                        ->where('requester_user_id', $user->id)
                        ->orWhere('responsible_user_id', $user->id)
                        ->orWhere('created_by', $user->id)));
            }

            if ($access['advance_review'] || $access['advance_approve']) {
                $add(fn (EloquentBuilder $reviews) => $reviews->where('status', 'submitted')->where('requester_user_id', '<>', $user->id)->where('responsible_user_id', '<>', $user->id));
            }

            if ($access['advance_disburse'] && $access['transactions_post']) {
                $add(fn (EloquentBuilder $disbursements) => $disbursements
                    ->where('status', 'approved')
                    ->whereNull('disbursed_at')
                    ->where('requester_user_id', '<>', $user->id)
                    ->where('responsible_user_id', '<>', $user->id)
                    ->whereDoesntHave('payoutTransaction'));
            }

            if ($access['finance_role'] && $access['advance_settle']) {
                $add(fn (EloquentBuilder $reviews) => $reviews
                    ->where('status', 'settlement_in_review')
                    ->where('requester_user_id', '<>', $user->id)
                    ->where('responsible_user_id', '<>', $user->id));
            }

            if ($access['finance_role'] && $access['advance_return'] && $access['transactions_post']) {
                $add(fn (EloquentBuilder $returns) => $returns
                    ->whereHas('transactions', fn (EloquentBuilder $transactions) => $transactions->where('type', 'advance_return')->where('status', 'submitted'))
                    ->where('requester_user_id', '<>', $user->id)
                    ->where('responsible_user_id', '<>', $user->id));
            }

            if ($access['finance_role'] && $access['advance_reimburse'] && $access['transactions_post']) {
                $add(fn (EloquentBuilder $reimbursements) => $reimbursements
                    ->where('status', 'reimbursement_due')
                    ->where('requester_user_id', '<>', $user->id)
                    ->where('responsible_user_id', '<>', $user->id));
            }

            if ($access['advance_submit']) {
                $add(fn (EloquentBuilder $settlements) => $settlements
                    ->whereIn('status', ['disbursed', 'partially_accounted', 'return_due', 'reimbursement_due'])
                    ->where('responsible_user_id', $user->id));
            }

            if ($access['finance_role'] && $access['advance_settle']) {
                $add(fn (EloquentBuilder $assistance) => $assistance
                    ->whereIn('status', ['disbursed', 'partially_accounted', 'return_due', 'reimbursement_due'])
                    ->where('requester_user_id', '<>', $user->id)
                    ->where('responsible_user_id', '<>', $user->id));
            }
        });
        $advanceCount = $advanceTaskQuery->distinct('operational_advances.id')->count('operational_advances.id');

        if ($access['advance_return'] && $access['finance_role'] && $access['transactions_post']) {
            $this->appendAdvanceTasks($items, (clone $advanceQuery)
                ->whereHas('transactions', fn (EloquentBuilder $transactions) => $transactions->where('type', 'advance_return')->where('status', 'submitted'))
                ->where('requester_user_id', '<>', $user->id)->where('responsible_user_id', '<>', $user->id)
                ->latest('updated_at')->limit(3), 'Verifikasi pengembalian sisa', 0);
        }

        $reimbursementQuery = ReimbursementClaim::query();
        $reimbursementTasks = (clone $reimbursementQuery)->where(function (EloquentBuilder $query) use ($user, $access): void {
            if ($access['reimbursements_review']) {
                $query->where(fn (EloquentBuilder $claims) => $claims->where('status', ReimbursementClaimStatus::Submitted->value)
                    ->where('claimant_user_id', '<>', $user->id));
            }
            if ($access['reimbursements_pay']) {
                $query->orWhere(fn (EloquentBuilder $claims) => $claims->whereIn('status', [ReimbursementClaimStatus::Approved->value, ReimbursementClaimStatus::PartiallyPaid->value])
                    ->where('claimant_user_id', '<>', $user->id));
            }
            if ($access['reimbursements_submit']) {
                $query->orWhere(fn (EloquentBuilder $claims) => $claims->where('status', ReimbursementClaimStatus::RevisionRequested->value)
                    ->where('claimant_user_id', $user->id));
            }
        });
        if ($access['reimbursements_review'] || $access['reimbursements_pay'] || $access['reimbursements_submit']) {
            $reimbursementCount = (clone $reimbursementTasks)->count();
        }
        if ($access['reimbursements_review']) {
            $this->appendReimbursementTasks($items, (clone $reimbursementQuery)->where('status', ReimbursementClaimStatus::Submitted->value)
                ->where('claimant_user_id', '<>', $user->id)->latest('updated_at')->limit(3), 'Periksa reimburse', 1);
        }
        if ($access['reimbursements_pay']) {
            $this->appendReimbursementTasks($items, (clone $reimbursementQuery)->whereIn('status', [ReimbursementClaimStatus::Approved->value, ReimbursementClaimStatus::PartiallyPaid->value])
                ->where('claimant_user_id', '<>', $user->id)->latest('updated_at')->limit(3), 'Bayar reimburse', 2, true);
        }
        if ($access['reimbursements_submit']) {
            $this->appendReimbursementTasks($items, (clone $reimbursementQuery)->where('status', ReimbursementClaimStatus::RevisionRequested->value)
                ->where('claimant_user_id', $user->id)->latest('updated_at')->limit(3), 'Perbaiki reimburse', 3);
        }

        if ($access['advance_review'] || $access['advance_approve']) {
            $this->appendAdvanceTasks($items, (clone $advanceQuery)->where('status', 'submitted')
                ->where('requester_user_id', '<>', $user->id)->where('responsible_user_id', '<>', $user->id)
                ->latest('submitted_at')->limit(3), $access['advance_approve'] ? 'Setujui pengajuan bon' : 'Periksa pengajuan bon', 1);
        }

        if ($access['finance_role'] && $access['advance_settle']) {
            $this->appendAdvanceTasks($items, (clone $advanceQuery)->where('status', 'settlement_in_review')
                ->where('requester_user_id', '<>', $user->id)->where('responsible_user_id', '<>', $user->id)
                ->latest('updated_at')->limit(3), 'Periksa pertanggungjawaban bon', 1);
        }

        if ($access['advance_disburse'] && $access['transactions_post']) {
            $this->appendAdvanceTasks($items, (clone $advanceQuery)->where('status', 'approved')->whereNull('disbursed_at')
                ->where('requester_user_id', '<>', $user->id)->where('responsible_user_id', '<>', $user->id)
                ->whereDoesntHave('payoutTransaction')->latest('approved_at')->limit(3), 'Cairkan bon', 2);
        }

        if ($access['finance_role'] && $access['advance_reimburse'] && $access['transactions_post']) {
            $this->appendAdvanceTasks($items, (clone $advanceQuery)->where('status', 'reimbursement_due')
                ->where('requester_user_id', '<>', $user->id)->where('responsible_user_id', '<>', $user->id)
                ->latest('updated_at')->limit(3), 'Bayar kekurangan bon', 2);
        }

        if ($access['advance_submit']) {
            $this->appendAdvanceTasks($items, (clone $advanceQuery)->whereIn('status', ['draft', 'revision_requested'])
                ->where(fn (EloquentBuilder $participants) => $participants
                    ->where('requester_user_id', $user->id)
                    ->orWhere('responsible_user_id', $user->id)
                    ->orWhere('created_by', $user->id))
                ->latest('updated_at')->limit(3), 'Lanjutkan pengajuan bon', 3);

            $this->appendAdvanceTasks($items, (clone $advanceQuery)->whereIn('status', ['disbursed', 'partially_accounted', 'return_due', 'reimbursement_due'])
                ->where('responsible_user_id', $user->id)
                ->latest('due_date')->limit(3), 'Selesaikan bon', 4);
        }

        if ($access['finance_role'] && $access['advance_settle']) {
            $this->appendAdvanceTasks($items, (clone $advanceQuery)->whereIn('status', ['disbursed', 'partially_accounted', 'return_due', 'reimbursement_due'])
                ->where('requester_user_id', '<>', $user->id)->where('responsible_user_id', '<>', $user->id)
                ->latest('due_date')->limit(3), 'Bantu pertanggungjawaban bon', 4);
        }

        $uniqueItems = collect($items)->unique('key')->sort(function (array $left, array $right): int {
            return ($left['priority'] <=> $right['priority'])
                ?: ($left['updated_at']->getTimestamp() <=> $right['updated_at']->getTimestamp());
        })->take(6)->values()->map(function (array $item): array {
            unset($item['key'], $item['priority']);

            return $item;
        })->all();

        return ['count' => $transactionCount + $advanceCount + $reimbursementCount, 'items' => $uniqueItems];
    }

    /** @param array<string, mixed> $access */
    private function hasDashboardTaskActions(array $access): bool
    {
        $canActOnTransactions = $access['transactions']
            && ($access['transaction_review'] || $access['transaction_create_types'] !== []);
        $canViewRelevantAdvances = $access['advances_detail_all'] || $access['advances_detail_own'];
        $canActOnAdvances = $canViewRelevantAdvances && (
            $access['advance_submit']
            || $access['advance_review']
            || $access['advance_approve']
            || ($access['advance_disburse'] && $access['transactions_post'])
            || ($access['finance_role'] && $access['advance_settle'])
            || ($access['finance_role'] && $access['advance_return'] && $access['transactions_post'])
            || ($access['finance_role'] && $access['advance_reimburse'] && $access['transactions_post'])
        );
        $canActOnReimbursements = $access['reimbursements_review'] || $access['reimbursements_pay'] || $access['reimbursements_submit'];

        return $canActOnTransactions || $canActOnAdvances || $canActOnReimbursements;
    }

    /** @param array<int, array<string, mixed>> $items */
    private function appendReimbursementTasks(array &$items, EloquentBuilder $query, string $action, int $priority, bool $payment = false): void
    {
        $claims = $query->with(['claimant:id,name', 'latestSubmission.items', 'submissions' => fn ($submissions) => $submissions->where('status', ReimbursementClaimStatus::Approved->value), 'submissions.items', 'payments'])
            ->get(['id', 'public_id', 'number', 'status', 'claimant_user_id', 'updated_at']);
        foreach ($claims as $claim) {
            $approvedSubmission = $claim->submissions->sortByDesc('revision_number')->first();
            $itemsTotal = BigDecimal::zero()->toScale(2);
            foreach (($payment ? ($approvedSubmission?->items ?? collect()) : ($claim->latestSubmission?->items ?? collect())) as $expenseItem) {
                $itemsTotal = $itemsTotal->plus(BigDecimal::of((string) $expenseItem->amount))->toScale(2);
            }
            $amount = $itemsTotal;
            if ($payment) {
                $paid = BigDecimal::zero()->toScale(2);
                foreach ($claim->payments->where('status', 'posted') as $transaction) {
                    $paid = $paid->plus(BigDecimal::of((string) $transaction->total_amount))->toScale(2);
                }
                $amount = $itemsTotal->minus($paid)->toScale(2);
                if ($amount->isLessThan('0')) {
                    $amount = BigDecimal::zero()->toScale(2);
                }
            }
            $items[] = [
                'key' => 'reimbursement-'.$claim->public_id,
                'priority' => $priority,
                'updated_at' => $claim->updated_at,
                'action' => $action,
                'title' => $claim->number,
                'reference' => 'Reimburse · '.$claim->claimant?->name,
                'status' => $claim->status,
                'amount' => (string) $amount,
                'due_date' => null,
                'actor' => $claim->claimant?->name,
                'url' => route('reimbursements.show', $claim),
            ];
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private function appendTransactionTasks(array &$items, EloquentBuilder $query, string $action, int $priority): void
    {
        foreach ($query->get(['id', 'public_id', 'number', 'type', 'description', 'total_amount', 'status', 'created_by', 'updated_at', 'submitted_at']) as $transaction) {
            $items[] = [
                'key' => 'transaction-'.$transaction->public_id,
                'priority' => $priority,
                'updated_at' => $transaction->updated_at,
                'action' => $action,
                'title' => $transaction->description,
                'reference' => $transaction->number,
                'status' => $transaction->status,
                'amount' => $transaction->total_amount,
                'due_date' => null,
                'actor' => $transaction->creator?->name,
                'url' => route('transactions.show', $transaction),
            ];
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private function appendAdvanceTasks(array &$items, EloquentBuilder $query, string $action, int $priority): void
    {
        foreach ($query->with('responsibleUser:id,name')->get([
            'id', 'public_id', 'number', 'purpose', 'status', 'requested_amount', 'due_date',
            'requester_user_id', 'responsible_user_id', 'created_by', 'updated_at',
        ]) as $advance) {
            $items[] = [
                'key' => 'advance-'.$advance->public_id,
                'priority' => $priority,
                'updated_at' => $advance->updated_at,
                'action' => $action,
                'title' => $advance->purpose,
                'reference' => $advance->number,
                'status' => $advance->status,
                'amount' => $advance->requested_amount,
                'due_date' => $advance->due_date?->format('d M Y'),
                'actor' => $advance->responsibleUser?->name,
                'url' => route('operational-advances.show', $advance),
            ];
        }
    }

    /**
     * @param  array{date_from: ?string, date_to: string, period?: 'all'}  $period
     * @param  array{cashflow: bool, transactions: bool, advances_all: bool, advances_own: bool, petugas: bool, finance_role: bool, transaction_review: bool, transactions_post: bool, transaction_create_types: array<int, string>, advance_review: bool, advance_approve: bool, advance_submit: bool, advance_disburse: bool, advance_settle: bool, advance_return: bool, advance_reimburse: bool}  $access
     * @return array<int, array<string, mixed>>
     */
    private function dashboardActivityFeed(User $user, array $period, array $access): array
    {
        $items = [];

        if ($access['transactions']) {
            $transactions = Transaction::query()
                ->whereNull('operational_advance_id')
                ->when($access['petugas'], fn (EloquentBuilder $query) => $query->where('created_by', $user->id))
                ->with('creator:id,name')
                ->latest('updated_at')
                ->limit(6)
                ->get(['id', 'public_id', 'number', 'type', 'description', 'total_amount', 'status', 'created_by', 'updated_at']);

            foreach ($transactions as $transaction) {
                $items[] = [
                    'key' => 'transaction-'.$transaction->public_id,
                    'type' => 'transaction',
                    'label' => ['income' => 'Pemasukan', 'expense' => 'Pengeluaran', 'transfer' => 'Transfer'][$transaction->type] ?? 'Transaksi',
                    'title' => $transaction->description,
                    'reference' => $transaction->number,
                    'status' => $transaction->status,
                    'amount' => $transaction->total_amount,
                    'actor' => $transaction->creator?->name,
                    'updated_at' => $transaction->updated_at,
                    'url' => route('transactions.show', $transaction),
                ];
            }
        } elseif ($access['cashflow']) {
            $movements = $this->cashMovementQuery($user, $period, false, $access)
                ->orderByDesc('occurred_at')->orderByDesc('id')->limit(6)->get();

            foreach ($movements as $movement) {
                $items[] = [
                    'key' => 'movement-'.$movement->id,
                    'type' => 'movement',
                    'label' => $movement->kind,
                    'title' => $movement->description,
                    'reference' => $movement->transaction_number,
                    'status' => null,
                    'amount' => $movement->amount,
                    'direction' => $movement->direction,
                    'actor' => $movement->person_name,
                    'updated_at' => CarbonImmutable::parse($movement->occurred_at),
                    'url' => $movement->transaction_public_id
                        ? route('transactions.show', ['transaction' => $movement->transaction_public_id])
                        : route('cashflow.index'),
                ];
            }
        }

        if ($access['advances_detail_all'] || $access['advances_detail_own']) {
            $advances = $this->dashboardAdvanceQuery($user, $access)
                ->with('responsibleUser:id,name')
                ->latest('updated_at')->limit(6)
                ->get(['id', 'public_id', 'number', 'purpose', 'requested_amount', 'status', 'responsible_user_id', 'updated_at']);

            foreach ($advances as $advance) {
                $items[] = [
                    'key' => 'advance-'.$advance->public_id,
                    'type' => 'advance',
                    'label' => 'Bon operasional',
                    'title' => $advance->purpose,
                    'reference' => $advance->number,
                    'status' => $advance->status,
                    'amount' => $advance->requested_amount,
                    'actor' => $advance->responsibleUser?->name,
                    'updated_at' => $advance->updated_at,
                    'url' => route('operational-advances.show', $advance),
                ];
            }
        } elseif ($user->can('audit_logs.view') && ! $access['transactions'] && ! $access['cashflow']) {
            $logs = AuditLog::query()
                ->whereIn('module', ['users', 'departments', 'categories', 'subcategories', 'activities', 'vendors', 'cash_accounts', 'fund_sources', 'payment_methods'])
                ->with('user:id,name')
                ->latest('created_at')->limit(6)->get(['id', 'module', 'description', 'user_id', 'created_at']);

            foreach ($logs as $log) {
                $items[] = [
                    'key' => 'audit-'.$log->id,
                    'type' => 'admin',
                    'label' => 'Aktivitas pengaturan',
                    'title' => $log->description,
                    'reference' => null,
                    'status' => null,
                    'amount' => null,
                    'actor' => $log->user?->name,
                    'updated_at' => $log->created_at,
                    'url' => null,
                ];
            }
        }

        usort($items, static fn (array $left, array $right): int => $right['updated_at']->getTimestamp() <=> $left['updated_at']->getTimestamp());

        return array_slice($items, 0, 8);
    }

    /** @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function report(User $user, array $filters): array
    {
        $access = $this->access($user);
        $cashflow = $access['cashflow']
            ? DB::query()->fromSub($this->cashMovementQuery($user, $filters, true, $access), 'cash_rows')
                ->orderByDesc('occurred_at')->orderByDesc('id')->paginate(25, ['*'], 'cash_page')->withQueryString()
            : $this->emptyPaginator('cash_page');

        $expenses = ($access['transactions'] || $access['advances_all'] || $access['advances_own'] || $access['reimbursements_all'] || $access['reimbursements_own'])
            ? DB::query()->fromSub($this->expenseQuery($user, $filters, true, $access), 'expenses')
                ->leftJoin('categories', 'categories.id', '=', 'expenses.category_id')
                ->leftJoin('subcategories', 'subcategories.id', '=', 'expenses.subcategory_id')
                ->leftJoin('activities', 'activities.id', '=', 'expenses.activity_id')
                ->leftJoin('users', 'users.id', '=', 'expenses.person_id')
                ->select('expenses.*', 'categories.name as category_name', 'subcategories.name as subcategory_name', 'activities.name as activity_name', 'users.name as person_name')
                ->orderByDesc('report_date')->orderByDesc('source_number')->paginate(25, ['*'], 'expense_page')->withQueryString()
            : $this->emptyPaginator('expense_page');

        $advances = ($access['advances_all'] || $access['advances_own'])
            ? $this->filteredAdvanceQuery($user, $filters, $access)
                ->with(['requester:id,name', 'responsibleUser:id,name', 'activity:id,name'])
                ->latest('created_at')->paginate(25, ['*'], 'advance_page')->withQueryString()
            : $this->emptyPaginator('advance_page');

        $summaries = $this->settlementWorkflow->summaries($advances->getCollection());
        $advances->getCollection()->each(function (OperationalAdvance $advance) use ($summaries): void {
            $this->attachAdvanceReportValues($advance, $summaries[$advance->id]);
        });

        $expenseAggregate = $this->money(DB::query()->fromSub($this->expenseQuery($user, $filters, true, $access), 'expenses')->sum('amount'));
        $cashQuery = $access['cashflow'] ? $this->cashMovementQuery($user, $filters, false, $access) : null;

        return [
            'cashflow' => $cashflow,
            'expenses' => $expenses,
            'advances' => $advances,
            'cash_in' => $cashQuery ? $this->money((clone $cashQuery)->where('direction', 'in')->sum('amount')) : '0.00',
            'cash_out' => $cashQuery ? $this->money((clone $cashQuery)->where('direction', 'out')->sum('amount')) : '0.00',
            'expense_total' => $expenseAggregate,
            'cash_event_totals' => $access['cashflow'] ? $this->advanceCashEventTotals($user, $filters, $access) : ['advance_payout' => '0.00', 'advance_return' => '0.00', 'advance_repay' => '0.00', 'reimburse_pay' => '0.00'],
            'filters' => $filters,
        ];
    }

    /** @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function exportRows(User $user, array $filters, bool $includeSourceItemIds = false): array
    {
        $rows = [
            ['Bagian', 'Tanggal', 'Jenis', 'Referensi', 'Uraian', 'Orang', 'Akun/Kategori', 'Kegiatan', 'Kas Masuk', 'Kas Keluar', 'Realisasi Beban', 'Sisa Pengembalian', 'Kewajiban Pembayaran', 'Jatuh Tempo', 'Hari Terlambat'],
        ];
        $access = $this->access($user);
        $cashVisible = $access['cashflow'];
        $cashQuery = $cashVisible ? $this->cashMovementQuery($user, $filters, true, $access) : null;
        $expenseQuery = $this->expenseQuery($user, $filters, true, $access);
        $advances = ($access['advances_all'] || $access['advances_own'])
            ? $this->filteredAdvanceQuery($user, $filters, $access)
                ->with(['requester:id,name', 'responsibleUser:id,name', 'activity:id,name'])->latest('created_at')->get()
            : collect();
        $advanceSummaries = $this->settlementWorkflow->summaries($advances);
        $advances->each(function (OperationalAdvance $advance) use ($advanceSummaries): void {
            $this->attachAdvanceReportValues($advance, $advanceSummaries[$advance->id]);
        });

        $rows[] = ['Ringkasan', '', '', '', 'Kas masuk', '', '', '', new SpreadsheetNumber((string) ($cashQuery ? (clone $cashQuery)->where('direction', 'in')->sum('amount') : '0.00'))];
        $rows[] = ['Ringkasan', '', '', '', 'Kas keluar', '', '', '', '', new SpreadsheetNumber((string) ($cashQuery ? (clone $cashQuery)->where('direction', 'out')->sum('amount') : '0.00'))];
        $rows[] = ['Ringkasan', '', '', '', 'Realisasi beban', '', '', '', '', '', new SpreadsheetNumber((string) DB::query()->fromSub($expenseQuery, 'expenses')->sum('amount'))];
        $rows[] = ['Ringkasan', '', '', '', 'Periode', $filters['date_from'].' s.d. '.$filters['date_to']];

        $cashRows = $cashQuery ? DB::query()->fromSub($cashQuery, 'cash_rows')->orderBy('occurred_at')->get() : collect();

        foreach ($cashRows as $row) {
            $rows[] = [
                'Arus kas', CarbonImmutable::parse($row->occurred_at), $row->kind, $row->transaction_number, $row->description,
                $row->person_name, $row->cash_account_name, $row->activity_name,
                $row->direction === 'in' ? new SpreadsheetNumber((string) $row->amount) : '', $row->direction === 'out' ? new SpreadsheetNumber((string) $row->amount) : '', '', '', '',
            ];
        }
        $expenseRows = DB::query()->fromSub($expenseQuery, 'expenses')
            ->leftJoin('categories', 'categories.id', '=', 'expenses.category_id')
            ->leftJoin('subcategories', 'subcategories.id', '=', 'expenses.subcategory_id')
            ->leftJoin('activities', 'activities.id', '=', 'expenses.activity_id')
            ->leftJoin('users', 'users.id', '=', 'expenses.person_id')
            ->select('expenses.*', 'categories.name as category_name', 'subcategories.name as subcategory_name', 'activities.name as activity_name', 'users.name as person_name')
            ->orderBy('report_date')->get();
        foreach ($expenseRows as $row) {
            $reportRow = [
                'Realisasi beban', CarbonImmutable::parse($row->report_date), $row->source_type, $row->source_number, $row->description,
                $row->person_name, trim(($row->category_name ?? '').' / '.($row->subcategory_name ?? ''), ' /'), $row->activity_name,
                '', '', new SpreadsheetNumber((string) $row->amount), '', '',
            ];
            if ($includeSourceItemIds) {
                $reportRow = array_pad($reportRow, 16, '');
                $reportRow[] = (int) $row->source_item_id;
            }
            $rows[] = $reportRow;
        }
        foreach ($advances as $advance) {
            $summary = $advanceSummaries[$advance->id];
            $rows[] = [
                'Kewajiban bon', CarbonImmutable::parse($advance->created_at), $advance->status, $advance->number, $advance->purpose,
                $advance->responsibleUser?->name, '', $advance->activity?->name,
                '', '', new SpreadsheetNumber($summary['accepted_expense']), new SpreadsheetNumber($summary['return_outstanding']), new SpreadsheetNumber($summary['reimbursement_outstanding']),
                $advance->due_date ? CarbonImmutable::parse($advance->due_date) : '', $advance->overdue_days,
            ];
        }

        return $rows;
    }

    /** @param array<string, mixed> $filters */
    public function cashMovementQuery(User $user, array $filters, bool $withLabels = false, ?array $access = null): Builder
    {
        $access ??= $this->access($user);
        $query = DB::table('cash_movements')
            ->leftJoin('transactions', 'transactions.id', '=', 'cash_movements.transaction_id')
            ->leftJoin('operational_advances as advances', 'advances.id', '=', 'transactions.operational_advance_id')
            ->join('cash_accounts', 'cash_accounts.id', '=', 'cash_movements.cash_account_id')
            ->leftJoin('users', 'users.id', '=', DB::raw('COALESCE(transactions.responsible_user_id, advances.responsible_user_id)'))
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('cash_movements.occurred_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('cash_movements.occurred_at', '<=', $date))
            ->when($filters['cash_account_id'] ?? null, fn (Builder $query, int $accountId) => $query->where('cash_movements.cash_account_id', $accountId))
            ->when($filters['person_user_id'] ?? null, fn (Builder $query, int $personId) => $query->whereRaw('COALESCE(transactions.responsible_user_id, advances.responsible_user_id) = ?', [$personId]))
            ->when($filters['activity_id'] ?? null, fn (Builder $query, int $activityId) => $query->where(function (Builder $query) use ($activityId): void {
                $query->where('advances.activity_id', $activityId)->orWhereExists(function (Builder $query) use ($activityId): void {
                    $query->selectRaw('1')->from('transaction_items')->whereColumn('transaction_items.transaction_id', 'transactions.id')->where('transaction_items.activity_id', $activityId);
                });
            }))
            ->when($filters['type'] ?? null, fn (Builder $query, string $type) => match ($type) {
                'transfer' => $query->whereIn('cash_movements.kind', ['transfer_in', 'transfer_out']),
                'reversal' => $query->where('cash_movements.kind', 'reversal'),
                'opening_balance' => $query->where('cash_movements.kind', 'opening_balance'),
                default => $query->where('transactions.type', $type),
            });

        if (! $access['transactions'] || $access['petugas']) {
            $query->where(function (Builder $query) use ($user): void {
                $query->whereNull('transactions.id')->orWhere('transactions.created_by', $user->id)->orWhere('advances.responsible_user_id', $user->id)->orWhere('advances.requester_user_id', $user->id);
            });
        }

        $query->leftJoin('activities as advance_activities', 'advance_activities.id', '=', 'advances.activity_id')
            ->select([
                'cash_movements.id', 'cash_movements.occurred_at', 'cash_movements.direction', 'cash_movements.amount', 'cash_movements.kind',
                'transactions.type as transaction_type', 'transactions.public_id as transaction_public_id', 'transactions.number as transaction_number', 'transactions.description',
                'cash_accounts.name as cash_account_name', 'users.name as person_name',
            ])->selectRaw('COALESCE(advance_activities.name, (SELECT activities.name FROM transaction_items INNER JOIN activities ON activities.id = transaction_items.activity_id WHERE transaction_items.transaction_id = transactions.id AND transaction_items.activity_id IS NOT NULL LIMIT 1)) as activity_name')
            ->selectRaw('COALESCE(advances.activity_id, (SELECT transaction_items.activity_id FROM transaction_items WHERE transaction_items.transaction_id = transactions.id AND transaction_items.activity_id IS NOT NULL LIMIT 1)) as activity_id');

        return $query;
    }

    /** @param array<string, mixed> $filters */
    public function expenseQuery(User $user, array $filters, bool $applyDimensions = true, ?array $access = null): Builder
    {
        $access ??= $this->access($user);
        $parts = [];
        $type = $filters['type'] ?? null;
        $transactionVisible = $access['transactions'];
        if ($transactionVisible && ($type === null || $type === 'expense')) {
            $normal = DB::table('transaction_items as items')
                ->join('transactions', 'transactions.id', '=', 'items.transaction_id')
                ->where('transactions.type', 'expense')->where('transactions.status', 'posted')
                ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('transactions.occurred_at', '>=', $date))
                ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('transactions.occurred_at', '<=', $date));
            if ($access['petugas']) {
                $normal->where('transactions.created_by', $user->id);
            }
            $normal->when($filters['person_user_id'] ?? null, fn (Builder $query, int $personId) => $query->where('transactions.responsible_user_id', $personId))
                ->when($filters['cash_account_id'] ?? null, fn (Builder $query, int $accountId) => $query->where('transactions.source_cash_account_id', $accountId))
                ->when($filters['activity_id'] ?? null, fn (Builder $query, int $activityId) => $query->where('items.activity_id', $activityId))
                ->when($applyDimensions ? ($filters['category_id'] ?? null) : null, fn (Builder $query, int $id) => $query->where('items.category_id', $id))
                ->when($applyDimensions ? ($filters['subcategory_id'] ?? null) : null, fn (Builder $query, int $id) => $query->where('items.subcategory_id', $id))
                ->selectRaw("transactions.occurred_at as report_date, 'expense' as source_type, transactions.number as source_number, items.description, items.category_id, items.subcategory_id, items.activity_id, transactions.responsible_user_id as person_id, items.subtotal as amount, items.id as source_item_id");
            $parts[] = $normal;
        }

        $advanceVisible = $access['advances_all'] || $access['advances_own'];
        if ($advanceVisible && in_array($type, [null, 'advance_settlement'], true)) {
            $items = DB::table('advance_settlement_items as items')
                ->join('advance_settlements as batches', 'batches.id', '=', 'items.advance_settlement_id')
                ->join('operational_advances as advances', 'advances.id', '=', 'batches.operational_advance_id')
                ->where('items.review_status', 'accepted')
                ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('items.occurred_at', '>=', $date))
                ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('items.occurred_at', '<=', $date))
                ->when($filters['advance_status'] ?? null, fn (Builder $query, string $status) => $query->where('advances.status', $status))
                ->when($filters['person_user_id'] ?? null, fn (Builder $query, int $personId) => $query->where('advances.responsible_user_id', $personId))
                ->when($filters['cash_account_id'] ?? null, fn (Builder $query, int $accountId) => $query->whereExists(function (Builder $query) use ($accountId): void {
                    $query->selectRaw('1')->from('transactions as payouts')->whereColumn('payouts.operational_advance_id', 'advances.id')->where('payouts.type', 'advance_payout')->where('payouts.status', 'posted')->where('payouts.source_cash_account_id', $accountId);
                }))
                ->when($filters['activity_id'] ?? null, fn (Builder $query, int $activityId) => $query->where('items.activity_id', $activityId))
                ->when($applyDimensions ? ($filters['category_id'] ?? null) : null, fn (Builder $query, int $id) => $query->where('items.category_id', $id))
                ->when($applyDimensions ? ($filters['subcategory_id'] ?? null) : null, fn (Builder $query, int $id) => $query->where('items.subcategory_id', $id))
                ->selectRaw("items.occurred_at as report_date, 'advance_settlement' as source_type, advances.number as source_number, items.description, items.category_id, items.subcategory_id, items.activity_id, advances.responsible_user_id as person_id, items.amount as amount, items.id as source_item_id");
            $this->scopeAdvanceVisibility($items, $user, $access);
            $parts[] = $items;
        }

        if ($advanceVisible && in_array($type, [null, 'advance_adjustment'], true)) {
            $adjustments = DB::table('advance_settlement_item_adjustments as adjustments')
                ->join('advance_settlement_items as items', 'items.id', '=', 'adjustments.advance_settlement_item_id')
                ->join('advance_settlements as batches', 'batches.id', '=', 'items.advance_settlement_id')
                ->join('operational_advances as advances', 'advances.id', '=', 'batches.operational_advance_id')
                ->where('items.review_status', 'accepted')->where('adjustments.status', 'approved')
                ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('adjustments.occurred_at', '>=', $date))
                ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('adjustments.occurred_at', '<=', $date))
                ->when($filters['advance_status'] ?? null, fn (Builder $query, string $status) => $query->where('advances.status', $status))
                ->when($filters['person_user_id'] ?? null, fn (Builder $query, int $personId) => $query->where('advances.responsible_user_id', $personId))
                ->when($filters['cash_account_id'] ?? null, fn (Builder $query, int $accountId) => $query->whereExists(function (Builder $query) use ($accountId): void {
                    $query->selectRaw('1')->from('transactions as payouts')->whereColumn('payouts.operational_advance_id', 'advances.id')->where('payouts.type', 'advance_payout')->where('payouts.status', 'posted')->where('payouts.source_cash_account_id', $accountId);
                }))
                ->when($filters['activity_id'] ?? null, fn (Builder $query, int $activityId) => $query->where('adjustments.activity_id', $activityId))
                ->when($applyDimensions ? ($filters['category_id'] ?? null) : null, fn (Builder $query, int $id) => $query->where('adjustments.category_id', $id))
                ->when($applyDimensions ? ($filters['subcategory_id'] ?? null) : null, fn (Builder $query, int $id) => $query->where('adjustments.subcategory_id', $id))
                ->selectRaw("adjustments.occurred_at as report_date, 'advance_adjustment' as source_type, advances.number as source_number, adjustments.description, adjustments.category_id, adjustments.subcategory_id, adjustments.activity_id, advances.responsible_user_id as person_id, adjustments.amount_delta as amount, items.id as source_item_id");
            $this->scopeAdvanceVisibility($adjustments, $user, $access);
            $parts[] = $adjustments;
        }

        $reimbursementVisible = $access['reimbursements_all'] || $access['reimbursements_own'];
        if ($reimbursementVisible && in_array($type, [null, 'reimbursement'], true)) {
            $reimbursements = DB::table('reimbursement_claim_items as items')
                ->join('reimbursement_claim_submissions as submissions', 'submissions.id', '=', 'items.reimbursement_claim_submission_id')
                ->join('reimbursement_claims as claims', 'claims.id', '=', 'submissions.reimbursement_claim_id')
                ->where('submissions.status', 'approved')
                ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('items.occurred_at', '>=', $date))
                ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('items.occurred_at', '<=', $date))
                ->when($filters['person_user_id'] ?? null, fn (Builder $query, int $personId) => $query->where('claims.claimant_user_id', $personId))
                ->when($filters['activity_id'] ?? null, fn (Builder $query, int $activityId) => $query->where('items.activity_id', $activityId))
                ->when($applyDimensions ? ($filters['category_id'] ?? null) : null, fn (Builder $query, int $id) => $query->where('items.category_id', $id))
                ->when($applyDimensions ? ($filters['subcategory_id'] ?? null) : null, fn (Builder $query, int $id) => $query->where('items.subcategory_id', $id))
                ->when($filters['cash_account_id'] ?? null, fn (Builder $query, int $accountId) => $query->whereExists(function (Builder $query) use ($accountId): void {
                    $query->selectRaw('1')->from('transactions as payouts')->whereColumn('payouts.reimbursement_claim_id', 'claims.id')
                        ->where('payouts.type', 'reimburse_pay')->where('payouts.status', 'posted')->where('payouts.source_cash_account_id', $accountId);
                }))
                ->selectRaw("items.occurred_at as report_date, 'reimbursement' as source_type, claims.number as source_number, items.description, items.category_id, items.subcategory_id, items.activity_id, claims.claimant_user_id as person_id, items.amount as amount, items.id as source_item_id");
            if (! $access['reimbursements_all']) {
                $reimbursements->where('claims.claimant_user_id', $user->id);
            }
            $parts[] = $reimbursements;
        }

        if ($parts === []) {
            return DB::table('transactions')->whereRaw('1 = 0')->selectRaw("NULL as report_date, NULL as source_type, NULL as source_number, NULL as description, NULL as category_id, NULL as subcategory_id, NULL as activity_id, NULL as person_id, '0.00' as amount, NULL as source_item_id");
        }

        $union = array_shift($parts);
        foreach ($parts as $part) {
            $union->unionAll($part);
        }

        return DB::query()->fromSub($union, 'expense_rows')
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('report_date', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('report_date', '<=', $date));
    }

    /** @return Collection<int, CashAccount> */
    public function cashAccountsWithBalances(): Collection
    {
        $balances = DB::table('cash_movements')->select('cash_account_id')
            ->selectRaw("SUM(CASE WHEN direction = 'in' THEN amount ELSE -amount END) as ledger_balance")
            ->groupBy('cash_account_id')->pluck('ledger_balance', 'cash_account_id');

        return CashAccount::query()->orderBy('name')->get()->each(function (CashAccount $account) use ($balances): void {
            $account->setAttribute('ledger_balance', (string) ($balances[$account->id] ?? '0.00'));
        });
    }

    /** @param array<string, mixed> $filters
     * @return array{advance_payout: string, advance_return: string, advance_repay: string, reimburse_pay: string}
     */
    public function advanceCashEventTotals(User $user, array $filters, ?array $access = null): array
    {
        $access ??= $this->access($user);
        $totals = ['advance_payout' => '0.00', 'advance_return' => '0.00', 'advance_repay' => '0.00', 'reimburse_pay' => '0.00'];
        $movements = $this->cashMovementQuery($user, $filters, false, $access);
        foreach ($totals as $type => $zero) {
            $direction = $type === 'advance_return' ? 'in' : 'out';
            $amount = (clone $movements)->where('transactions.type', $type)
                ->reorder()
                ->select([])
                ->selectRaw('COALESCE(SUM(CASE WHEN cash_movements.direction = ? THEN cash_movements.amount ELSE -cash_movements.amount END), 0) as net_amount', [$direction])
                ->value('net_amount');
            $net = BigDecimal::of((string) ($amount ?? '0'))->toScale(2);
            $totals[$type] = (string) ($net->isLessThan('0') ? BigDecimal::zero()->toScale(2) : $net);
        }

        return $totals;
    }

    /** @param array<string, mixed> $period */
    private function cashChart(User $user, array $period, array $access): array
    {
        $bucket = $this->dateBucketExpression('cash_movements.occurred_at');
        $rows = $this->cashMovementQuery($user, $period, false, $access)
            ->select([])
            ->selectRaw($bucket.' as period_bucket')
            ->selectRaw("SUM(CASE WHEN direction = 'in' THEN amount ELSE 0 END) as cash_in")
            ->selectRaw("SUM(CASE WHEN direction = 'out' THEN amount ELSE 0 END) as cash_out")
            ->groupBy('period_bucket')->orderBy('period_bucket')->get();

        return $rows->take(-6)->map(fn ($row): array => ['label' => $this->monthLabel($row->period_bucket), 'in' => (string) $row->cash_in, 'out' => (string) $row->cash_out])->all();
    }

    /** @param array<string, mixed> $period */
    private function expenseChart(User $user, array $period, string $dimension, array $access): array
    {
        $column = $dimension === 'activity' ? 'activity_id' : 'category_id';
        $nameTable = $dimension === 'activity' ? 'activities' : 'categories';
        $query = DB::query()->fromSub($this->expenseQuery($user, $period, true, $access), 'expenses')
            ->leftJoin($nameTable, $nameTable.'.id', '=', 'expenses.'.$column)
            ->select('expenses.'.$column.' as dimension_id', $nameTable.'.name as name')
            ->selectRaw('SUM(expenses.amount) as amount')
            ->groupBy('dimension_id', 'name')->orderByDesc('amount')->limit(8);

        return $query->get()->map(fn ($row): array => ['label' => $row->name ?? 'Tanpa '.($dimension === 'activity' ? 'kegiatan' : 'kategori'), 'amount' => (string) $row->amount])->all();
    }

    /** @param array<string, mixed> $period */
    private function expenseTrend(User $user, array $period, array $access): array
    {
        $bucket = $this->dateBucketExpression('report_date');

        return DB::query()->fromSub($this->expenseQuery($user, $period, true, $access), 'expenses')
            ->selectRaw($bucket.' as period_bucket')->selectRaw('SUM(amount) as amount')
            ->groupBy('period_bucket')->orderBy('period_bucket')->get()->take(-6)
            ->map(fn ($row): array => ['label' => $this->monthLabel($row->period_bucket), 'amount' => (string) $row->amount])->all();
    }

    private function dateBucketExpression(string $column): string
    {
        return match (DB::connection()->getDriverName()) {
            'mysql' => "DATE_FORMAT($column, '%Y-%m')",
            'sqlite' => "strftime('%Y-%m', $column)",
            'pgsql' => "to_char(date_trunc('month', $column), 'YYYY-MM')",
            default => "SUBSTRING(CAST($column AS VARCHAR), 1, 7)",
        };
    }

    private function scopeAdvanceVisibility(Builder $query, User $user, array $access): void
    {
        if (! $access['advances_all']) {
            $query->where(fn (Builder $query) => $query->where('advances.requester_user_id', $user->id)->orWhere('advances.responsible_user_id', $user->id));
        }
    }

    /** @return array{cashflow: bool, transactions: bool, advances_all: bool, advances_own: bool, reimbursements_all: bool, reimbursements_own: bool, reimbursements_review: bool, reimbursements_pay: bool, reimbursements_submit: bool, petugas: bool, finance_role: bool, transaction_review: bool, transactions_post: bool, transaction_create_types: array<int, string>, advance_review: bool, advance_approve: bool, advance_submit: bool, advance_disburse: bool, advance_settle: bool, advance_return: bool, advance_reimburse: bool} */
    private function access(User $user): array
    {
        $canViewAllAdvances = $user->can('operational_advances.report') || $user->can('operational_advances.view');
        $canViewAllReimbursements = $user->can('reimbursements.report') || $user->can('reimbursements.view');

        return [
            'cashflow' => $user->can('cashflow.view'),
            'transactions' => $user->can('transactions.view'),
            'advances_all' => $canViewAllAdvances,
            'advances_own' => $user->can('operational_advances.view_own'),
            'reimbursements_all' => $canViewAllReimbursements,
            'reimbursements_own' => $user->can('reimbursements.view_own'),
            'reimbursements_review' => $user->hasRole('keuangan_sarpras') && $user->can('reimbursements.review'),
            'reimbursements_pay' => $user->hasRole('keuangan_sarpras') && $user->can('reimbursements.pay') && $user->can('transactions.post'),
            'reimbursements_submit' => $user->hasRole('driver') && $user->can('reimbursements.submit'),
            'advances_detail_all' => $user->can('operational_advances.view'),
            'advances_detail_own' => $user->can('operational_advances.view_own'),
            'petugas' => $user->hasRole('petugas_sarpras'),
            'finance_role' => $user->hasRole('keuangan_sarpras'),
            'transaction_review' => $user->can('transactions.review'),
            'transactions_post' => $user->can('transactions.post'),
            'transaction_create_types' => array_values(array_filter(['income', 'expense', 'transfer'], fn (string $type): bool => $user->can('transactions.'.$type.'.create'))),
            'advance_review' => $user->can('operational_advances.review'),
            'advance_approve' => $user->can('operational_advances.approve'),
            'advance_submit' => $user->can('operational_advances.submit'),
            'advance_disburse' => $user->can('operational_advances.disburse'),
            'advance_settle' => $user->can('operational_advances.settle'),
            'advance_return' => $user->can('operational_advances.return'),
            'advance_reimburse' => $user->can('operational_advances.reimburse'),
        ];
    }

    /** @param array{cashflow: bool, transactions: bool, advances_all: bool, advances_own: bool, petugas: bool} $access */
    private function advanceQuery(User $user, array $access): EloquentBuilder
    {
        $query = OperationalAdvance::query();
        if (! $access['advances_all']) {
            $query->where(fn (EloquentBuilder $query) => $query->where('requester_user_id', $user->id)->orWhere('responsible_user_id', $user->id));
        }

        return $query;
    }

    /** @param array{advances_detail_all: bool, advances_detail_own: bool} $access */
    private function dashboardAdvanceQuery(User $user, array $access): EloquentBuilder
    {
        $query = OperationalAdvance::query();

        if ($access['advances_detail_all']) {
            return $query;
        }

        if ($access['advances_detail_own']) {
            return $query->where(fn (EloquentBuilder $builder) => $builder
                ->where('requester_user_id', $user->id)
                ->orWhere('responsible_user_id', $user->id));
        }

        return $query->whereRaw('1 = 0');
    }

    /** @param array<string, mixed> $filters
     * @param  array{cashflow: bool, transactions: bool, advances_all: bool, advances_own: bool, petugas: bool}  $access
     */
    private function filteredAdvanceQuery(User $user, array $filters, array $access): EloquentBuilder
    {
        return $this->advanceQuery($user, $access)
            ->when($filters['person_user_id'] ?? null, fn ($query, int $personId) => $query->where(fn ($query) => $query->where('requester_user_id', $personId)->orWhere('responsible_user_id', $personId)))
            ->when($filters['activity_id'] ?? null, fn ($query, int $activityId) => $query->where('activity_id', $activityId))
            ->when($filters['cash_account_id'] ?? null, fn ($query, int $accountId) => $query->whereHas('transactions', fn ($query) => $query->where('type', 'advance_payout')->where('status', 'posted')->where('source_cash_account_id', $accountId)))
            ->when($filters['category_id'] ?? null, fn ($query, int $categoryId) => $query->where(function ($query) use ($categoryId): void {
                $query->whereHas('settlements.items', fn ($query) => $query->where('review_status', 'accepted')->where('category_id', $categoryId))
                    ->orWhereHas('settlements.items.adjustments', fn ($query) => $query->where('status', 'approved')->where('category_id', $categoryId));
            }))
            ->when($filters['subcategory_id'] ?? null, fn ($query, int $subcategoryId) => $query->where(function ($query) use ($subcategoryId): void {
                $query->whereHas('settlements.items', fn ($query) => $query->where('review_status', 'accepted')->where('subcategory_id', $subcategoryId))
                    ->orWhereHas('settlements.items.adjustments', fn ($query) => $query->where('status', 'approved')->where('subcategory_id', $subcategoryId));
            }))
            ->when($filters['advance_status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->whereBetween('created_at', [$filters['date_from'].' 00:00:00', $filters['date_to'].' 23:59:59']);
    }

    private function emptyPaginator(string $pageName): LengthAwarePaginator
    {
        return new LengthAwarePaginator(collect(), 0, 25, 1, ['path' => request()->url(), 'pageName' => $pageName]);
    }

    private function money(mixed $amount): string
    {
        return (string) BigDecimal::of((string) ($amount ?? '0'))->toScale(2);
    }

    private function monthLabel(string $period): string
    {
        return CarbonImmutable::parse($period.'-01')->locale('id')->translatedFormat('M Y');
    }

    private function dateLabel(mixed $value): string
    {
        return CarbonImmutable::parse($value)->locale('id')->translatedFormat('d M Y H:i');
    }

    /** @param array<string, string> $summary */
    private function attachAdvanceReportValues(OperationalAdvance $advance, array $summary): void
    {
        $open = BigDecimal::of($summary['return_outstanding'])->plus($summary['reimbursement_outstanding'])->isGreaterThan('0');
        $overdueDays = $open ? $advance->overdueDaysAt(now()->toImmutable()) : 0;
        $advance->setAttribute('report_summary', $summary);
        $advance->setAttribute('report_outstanding_gross', (string) BigDecimal::of($summary['return_outstanding'])->plus($summary['reimbursement_outstanding'])->toScale(2));
        $advance->setAttribute('overdue_days', $overdueDays);
    }
}
