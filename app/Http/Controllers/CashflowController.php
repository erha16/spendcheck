<?php

namespace App\Http\Controllers;

use App\Models\CashAccount;
use Brick\Math\BigDecimal;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CashflowController extends Controller
{
    /** @var array<string, string> */
    private const MOVEMENT_TYPES = [
        'income' => 'Pemasukan',
        'expense' => 'Pengeluaran',
        'transfer_in' => 'Transfer masuk',
        'transfer_out' => 'Transfer keluar',
        'opening_balance' => 'Saldo awal',
        'advance_payout' => 'Pencairan bon',
        'advance_return' => 'Pengembalian sisa bon',
        'advance_repay' => 'Pembayaran penggantian ke penerima',
        'reimburse_pay' => 'Pembayaran reimburse',
        'reversal' => 'Pembalikan transaksi',
    ];

    public function index(Request $request): View|JsonResponse
    {
        Gate::authorize('cashflow.view');

        $filters = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'cash_account_ids' => ['nullable', 'array'],
            'cash_account_ids.*' => ['integer', 'distinct', 'exists:cash_accounts,id'],
            'movement_kinds' => ['nullable', 'array'],
            'movement_kinds.*' => ['string', 'distinct', Rule::in(array_keys(self::MOVEMENT_TYPES))],
            'quick_filter' => ['nullable', 'string', Rule::in(['all', 'in', 'out', 'transfer'])],
            'period' => ['nullable', 'string', Rule::in(['all'])],
            'search' => ['nullable', 'string', 'max:120'],
        ]);

        $allPeriodRequested = ($filters['period'] ?? null) === 'all';
        $hasDateInput = ! empty($filters['date_from']) || ! empty($filters['date_to']);

        if ($allPeriodRequested && ! $hasDateInput) {
            unset($filters['date_from'], $filters['date_to']);
        } elseif (empty($filters['date_from']) && empty($filters['date_to'])) {
            unset($filters['period']);
            $filters['date_from'] = now()->startOfMonth()->toDateString();
            $filters['date_to'] = now()->toDateString();
        } else {
            unset($filters['period']);
        }

        $accountBalances = DB::table('cash_movements')
            ->select('cash_account_id')
            ->selectRaw("SUM(CASE WHEN direction = 'in' THEN amount ELSE -amount END) as ledger_balance")
            ->groupBy('cash_account_id');
        $cashAccounts = CashAccount::query()
            ->leftJoinSub($accountBalances, 'account_balances', 'account_balances.cash_account_id', '=', 'cash_accounts.id')
            ->select('cash_accounts.*')
            ->selectRaw('COALESCE(account_balances.ledger_balance, 0) as ledger_balance')
            ->orderBy('cash_accounts.name')
            ->get();

        if ($request->expectsJson()) {
            return response()->json($cashAccounts->map(fn (CashAccount $account): array => [
                'id' => $account->id,
                'name' => $account->name,
                'balance' => $account->ledger_balance,
            ]));
        }

        $selectedAccountIds = array_map('intval', $filters['cash_account_ids'] ?? []);
        $selectedAccounts = $selectedAccountIds === []
            ? $cashAccounts
            : $cashAccounts->whereIn('id', $selectedAccountIds);
        $currentBalance = (string) $selectedAccounts->reduce(
            fn (BigDecimal $balance, CashAccount $account): BigDecimal => $balance->plus((string) $account->ledger_balance),
            BigDecimal::of('0.00'),
        )->toScale(2);
        $periodTotals = DB::table('cash_movements')
            ->when($selectedAccountIds !== [], fn (Builder $query) => $query->whereIn('cash_account_id', $selectedAccountIds))
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('occurred_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('occurred_at', '<=', $date))
            ->selectRaw("COALESCE(SUM(CASE WHEN direction = 'in' THEN amount ELSE 0 END), 0) as cash_in")
            ->selectRaw("COALESCE(SUM(CASE WHEN direction = 'out' THEN amount ELSE 0 END), 0) as cash_out")
            ->first();
        $periodEndDate = $filters['date_to'] ?? now()->toDateString();
        $periodEndBalanceValue = DB::table('cash_movements')
            ->when($selectedAccountIds !== [], fn (Builder $query) => $query->whereIn('cash_account_id', $selectedAccountIds))
            ->whereDate('occurred_at', '<=', $periodEndDate)
            ->selectRaw("COALESCE(SUM(CASE WHEN direction = 'in' THEN amount ELSE -amount END), 0) as ledger_balance")
            ->value('ledger_balance') ?? '0';

        $movementQuery = $this->ledgerRows();
        $movements = DB::query()->fromSub($movementQuery, 'ledger')
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('occurred_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('occurred_at', '<=', $date))
            ->when($filters['cash_account_ids'] ?? [], fn (Builder $query, array $accountIds) => $query->whereIn('cash_account_id', $accountIds))
            ->when($filters['movement_kinds'] ?? [], fn (Builder $query, array $kinds) => $query->whereIn('kind', $kinds))
            ->when(($filters['quick_filter'] ?? 'all') === 'in', fn (Builder $query) => $query->where('direction', 'in'))
            ->when(($filters['quick_filter'] ?? 'all') === 'out', fn (Builder $query) => $query->where('direction', 'out'))
            ->when(($filters['quick_filter'] ?? 'all') === 'transfer', fn (Builder $query) => $query->whereIn('kind', ['transfer_in', 'transfer_out']))
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query->where(function (Builder $query) use ($search): void {
                $query->where('transaction_number', 'like', '%'.$search.'%')
                    ->orWhere('description', 'like', '%'.$search.'%');
            }))
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('cashflow.index', [
            'cashAccounts' => $cashAccounts,
            'currentBalance' => $currentBalance,
            'periodEndBalance' => (string) BigDecimal::of((string) $periodEndBalanceValue)->toScale(2),
            'periodEndDate' => $periodEndDate,
            'periodTotals' => [
                'cash_in' => (string) BigDecimal::of((string) $periodTotals->cash_in)->toScale(2),
                'cash_out' => (string) BigDecimal::of((string) $periodTotals->cash_out)->toScale(2),
            ],
            'movements' => $movements,
            'filters' => $filters,
            'movementTypes' => self::MOVEMENT_TYPES,
        ]);
    }

    private function ledgerRows(): Builder
    {
        return DB::table('cash_movements')
            ->leftJoin('transactions', 'transactions.id', '=', 'cash_movements.transaction_id')
            ->leftJoin('opening_balance_requests', 'opening_balance_requests.id', '=', 'cash_movements.opening_balance_request_id')
            ->join('cash_accounts', 'cash_accounts.id', '=', 'cash_movements.cash_account_id')
            ->select([
                'cash_movements.id',
                'cash_movements.cash_account_id',
                'cash_accounts.name as cash_account_name',
                'cash_movements.transaction_id',
                'transactions.public_id as transaction_public_id',
                'cash_movements.kind',
                'cash_movements.direction',
                'cash_movements.amount',
                'cash_movements.occurred_at',
                'cash_movements.recorded_at',
            ])
            ->selectRaw("COALESCE(transactions.number, '-') as transaction_number")
            ->selectRaw("COALESCE(transactions.description, opening_balance_requests.reason, 'Pergerakan kas') as description")
            ->selectRaw("SUM(CASE WHEN cash_movements.direction = 'in' THEN cash_movements.amount ELSE -cash_movements.amount END) OVER (PARTITION BY cash_movements.cash_account_id ORDER BY cash_movements.occurred_at, cash_movements.id ROWS BETWEEN UNBOUNDED PRECEDING AND CURRENT ROW) as running_balance");
    }
}
