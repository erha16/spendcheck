<?php

use App\Http\Controllers\Admin\DepartmentController;
use App\Http\Controllers\Admin\MasterDataController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AdvanceSettlementController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\CashflowController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FinancialReportController;
use App\Http\Controllers\OpeningBalanceController;
use App\Http\Controllers\OpeningBalancePageController;
use App\Http\Controllers\OperationalAdvanceCashEventController;
use App\Http\Controllers\OperationalAdvanceController;
use App\Http\Controllers\ReimbursementClaimController;
use App\Http\Controllers\TransactionController;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route(auth()->check() ? 'dashboard' : 'login');
})->name('home');

if (app()->environment(['local', 'testing'])) {
    Route::view('/design-system/showcase', 'design-system.showcase')->name('design-system.showcase');
}

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:5,1');
});

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/reports/financial', [FinancialReportController::class, 'index'])->name('reports.financial');
    Route::get('/reports/financial/export/{format}', [FinancialReportController::class, 'export'])->whereIn('format', ['excel', 'pdf', 'xlsx'])->name('reports.financial.export');
    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::get('/transactions/review', [TransactionController::class, 'reviewQueue'])->name('transactions.review-queue');
    Route::get('/transactions/create/{type?}', [TransactionController::class, 'create'])->whereIn('type', ['income', 'expense', 'transfer'])->name('transactions.create');
    Route::post('/transactions', [TransactionController::class, 'store'])->name('transactions.store');
    Route::get('/transactions/{transaction}/corrections/create', [TransactionController::class, 'createCorrection'])->name('transactions.corrections.create');
    Route::post('/transactions/{transaction}/corrections', [TransactionController::class, 'storeCorrection'])->name('transactions.corrections.store');
    Route::get('/transactions/{transaction}', [TransactionController::class, 'show'])->name('transactions.show');
    Route::get('/transactions/{transaction}/edit', [TransactionController::class, 'edit'])->name('transactions.edit');
    Route::put('/transactions/{transaction}', [TransactionController::class, 'update'])->name('transactions.update');
    Route::post('/transactions/{transaction}/submit', [TransactionController::class, 'submit'])->name('transactions.submit');
    Route::post('/transactions/{transaction}/review', [TransactionController::class, 'review'])->name('transactions.review');
    Route::post('/transactions/{transaction}/post', [TransactionController::class, 'post'])->name('transactions.post');
    Route::post('/transactions/{transaction}/cancel', [TransactionController::class, 'cancel'])->name('transactions.cancel');
    Route::get('/transactions/{transaction}/attachments/{attachment}/{mode?}', [TransactionController::class, 'attachment'])
        ->whereIn('mode', ['preview', 'download'])->name('transactions.attachments');
    Route::get('/cashflow', [CashflowController::class, 'index'])->name('cashflow.index');
    Route::get('/reimbursements', [ReimbursementClaimController::class, 'index'])->name('reimbursements.index');
    Route::get('/reimbursements/create', [ReimbursementClaimController::class, 'create'])->name('reimbursements.create');
    Route::post('/reimbursements', [ReimbursementClaimController::class, 'store'])->name('reimbursements.store');
    Route::get('/reimbursements/{reimbursementClaim}/revise', [ReimbursementClaimController::class, 'revise'])->name('reimbursements.revise');
    Route::post('/reimbursements/{reimbursementClaim}/submissions', [ReimbursementClaimController::class, 'resubmit'])->name('reimbursements.submissions.store');
    Route::post('/reimbursements/{reimbursementClaim}/review', [ReimbursementClaimController::class, 'review'])->name('reimbursements.review');
    Route::post('/reimbursements/{reimbursementClaim}/payments', [ReimbursementClaimController::class, 'pay'])->name('reimbursements.pay');
    Route::post('/reimbursements/{reimbursementClaim}/payments/{paymentTransaction}/corrections', [ReimbursementClaimController::class, 'correctPayment'])->name('reimbursements.payments.correct');
    Route::get('/reimbursements/{reimbursementClaim}/attachments/{attachment}', [ReimbursementClaimController::class, 'attachment'])->name('reimbursements.attachments');
    Route::get('/reimbursements/{reimbursementClaim}', [ReimbursementClaimController::class, 'show'])->name('reimbursements.show');
    Route::get('/operational-advances', [OperationalAdvanceController::class, 'index'])->name('operational-advances.index');
    Route::get('/operational-advances/create', [OperationalAdvanceController::class, 'create'])->name('operational-advances.create');
    Route::post('/operational-advances', [OperationalAdvanceController::class, 'store'])->name('operational-advances.store');
    Route::get('/operational-advances/{operationalAdvance}/attachments/{attachment}/{mode?}', [OperationalAdvanceController::class, 'attachment'])
        ->whereIn('mode', ['preview', 'download'])->name('operational-advances.attachments');
    Route::get('/operational-advances/{operationalAdvance}/edit', [OperationalAdvanceController::class, 'edit'])->name('operational-advances.edit');
    Route::put('/operational-advances/{operationalAdvance}', [OperationalAdvanceController::class, 'update'])->name('operational-advances.update');
    Route::post('/operational-advances/{operationalAdvance}/submit', [OperationalAdvanceController::class, 'submit'])->name('operational-advances.submit');
    Route::post('/operational-advances/{operationalAdvance}/review', [OperationalAdvanceController::class, 'review'])->name('operational-advances.review');
    Route::post('/operational-advances/{operationalAdvance}/approve', [OperationalAdvanceController::class, 'approve'])->name('operational-advances.approve');
    Route::post('/operational-advances/{operationalAdvance}/cancel', [OperationalAdvanceController::class, 'cancel'])->name('operational-advances.cancel');
    Route::post('/operational-advances/{operationalAdvance}/disburse', [OperationalAdvanceController::class, 'disburse'])->name('operational-advances.disburse');
    Route::post('/operational-advances/{operationalAdvance}/payout-correction', [OperationalAdvanceController::class, 'correctPayout'])->name('operational-advances.payout-correction');
    Route::post('/operational-advances/{operationalAdvance}/returns', [OperationalAdvanceCashEventController::class, 'submitReturn'])->name('operational-advances.returns.store');
    Route::post('/operational-advances/{operationalAdvance}/returns/{transaction}/receive', [OperationalAdvanceCashEventController::class, 'receiveReturn'])->name('operational-advances.returns.receive');
    Route::post('/operational-advances/{operationalAdvance}/returns/{transaction}/reject', [OperationalAdvanceCashEventController::class, 'rejectReturn'])->name('operational-advances.returns.reject');
    Route::post('/operational-advances/{operationalAdvance}/reimbursements', [OperationalAdvanceCashEventController::class, 'payReimbursement'])->name('operational-advances.reimbursements.store');
    Route::post('/operational-advances/{operationalAdvance}/cash-events/{transaction}/correction', [OperationalAdvanceCashEventController::class, 'correct'])->name('operational-advances.cash-events.correct');
    Route::get('/operational-advances/{operationalAdvance}/settlements/create', [AdvanceSettlementController::class, 'create'])->name('operational-advances.settlements.create');
    Route::post('/operational-advances/{operationalAdvance}/settlements', [AdvanceSettlementController::class, 'store'])->name('operational-advances.settlements.store');
    Route::get('/operational-advances/{operationalAdvance}/settlements/items/{item}/revisions/create', [AdvanceSettlementController::class, 'createRevision'])->name('operational-advances.settlement-items.revisions.create');
    Route::post('/operational-advances/{operationalAdvance}/settlements/items/{item}/revisions', [AdvanceSettlementController::class, 'revise'])->name('operational-advances.settlement-items.revisions.store');
    Route::post('/operational-advances/{operationalAdvance}/settlements/{advanceSettlement}/items/{item}/review', [AdvanceSettlementController::class, 'reviewItem'])->name('operational-advances.settlement-items.review');
    Route::post('/operational-advances/{operationalAdvance}/settlements/{advanceSettlement}/reject', [AdvanceSettlementController::class, 'rejectBatch'])->name('operational-advances.settlements.reject');
    Route::post('/operational-advances/{operationalAdvance}/settlements/items/{item}/adjustments', [AdvanceSettlementController::class, 'requestAdjustment'])->name('operational-advances.settlement-items.adjustments.store');
    Route::post('/operational-advances/{operationalAdvance}/settlements/items/{item}/adjustments/{adjustmentGroupId}/review', [AdvanceSettlementController::class, 'reviewAdjustment'])->name('operational-advances.settlement-items.adjustments.review');
    Route::get('/operational-advances/{operationalAdvance}/settlements/{advanceSettlement}/items/{item}/attachments/{attachment}/{mode?}', [AdvanceSettlementController::class, 'attachment'])
        ->whereIn('mode', ['preview', 'download'])->name('operational-advances.settlement-attachments');
    Route::get('/operational-advances/{operationalAdvance}', [OperationalAdvanceController::class, 'show'])->name('operational-advances.show');
    Route::post('/cash-accounts/opening-balances', [OpeningBalanceController::class, 'store'])->name('cash-accounts.opening-balances.store');
    Route::post('/cash-accounts/opening-balances/{openingBalanceRequest:public_id}/review', [OpeningBalanceController::class, 'review'])->name('cash-accounts.opening-balances.review');
    Route::get('/opening-balances', [OpeningBalancePageController::class, 'index'])->name('opening-balances.index');
    Route::post('/opening-balances', [OpeningBalancePageController::class, 'store'])->name('opening-balances.store');
    Route::post('/opening-balances/{openingBalanceRequest:public_id}/review', [OpeningBalancePageController::class, 'review'])->name('opening-balances.review');

    Route::prefix('admin')->name('admin.')->group(function (): void {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::patch('/users/{user}/roles', [UserController::class, 'updateRoles'])->name('users.roles.update');
        Route::patch('/users/{user}/status', [UserController::class, 'updateStatus'])->name('users.status.update');
        Route::put('/users/{user}/password', [UserController::class, 'resetPassword'])->name('users.password.update');
        Route::resource('departments', DepartmentController::class)->except(['show', 'destroy'])->names('departments');
        Route::patch('/departments/{department}/status', [DepartmentController::class, 'updateStatus'])->name('departments.status.update');
        Route::prefix('master/{resource}')->name('master.')->controller(MasterDataController::class)->group(function (): void {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{record}', 'show')->name('show');
            Route::get('/{record}/edit', 'edit')->name('edit');
            Route::put('/{record}', 'update')->name('update');
            Route::patch('/{record}/status', 'updateStatus')->name('status.update');
            Route::delete('/{record}', 'destroy')->name('destroy');
        });
        Route::get('/audit-logs', function (Request $request) {
            Gate::authorize('audit_logs.view');

            $filters = $request->validate([
                'search' => ['nullable', 'string', 'max:200'],
                'module' => ['nullable', 'string', 'max:100'],
                'from' => ['nullable', 'date_format:Y-m-d'],
                'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            ]);
            $search = trim($filters['search'] ?? '');
            $module = $filters['module'] ?? '';
            $from = $filters['from'] ?? '';
            $to = $filters['to'] ?? '';

            $auditLogQuery = AuditLog::query()->with('user');

            if ($search !== '') {
                $auditLogQuery->where(function ($query) use ($search): void {
                    $query->where('action', 'like', '%'.$search.'%')
                        ->orWhere('module', 'like', '%'.$search.'%')
                        ->orWhere('description', 'like', '%'.$search.'%')
                        ->orWhereHas('user', fn ($userQuery) => $userQuery->where('name', 'like', '%'.$search.'%'));
                });
            }

            if ($module !== '') {
                $auditLogQuery->where('module', $module);
            }

            if ($from !== '') {
                $auditLogQuery->whereDate('created_at', '>=', $from);
            }

            if ($to !== '') {
                $auditLogQuery->whereDate('created_at', '<=', $to);
            }

            return view('admin.audit-logs.index', [
                'auditLogs' => $auditLogQuery->latest('created_at')->paginate(25)->withQueryString(),
                'modules' => AuditLog::query()->select('module')->distinct()->orderBy('module')->pluck('module'),
                'activeFilterCount' => collect([$module, $from, $to])->filter(fn (string $value): bool => $value !== '')->count(),
                'search' => $search,
                'module' => $module,
                'from' => $from,
                'to' => $to,
            ]);
        })->name('audit-logs.index');
    });
});
