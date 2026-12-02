<?php

namespace App\Http\Controllers;

use App\Http\Requests\CorrectReimbursementPaymentRequest;
use App\Http\Requests\PayReimbursementClaimRequest;
use App\Http\Requests\ReviewReimbursementClaimRequest;
use App\Http\Requests\SubmitReimbursementClaimRequest;
use App\Models\Activity;
use App\Models\CashAccount;
use App\Models\Category;
use App\Models\ReimbursementClaim;
use App\Models\ReimbursementClaimAttachment;
use App\Models\ReimbursementClaimStatus;
use App\Models\Subcategory;
use App\Models\Transaction;
use App\Models\Vendor;
use App\Services\ReimbursementClaimWorkflow;
use Brick\Math\BigDecimal;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReimbursementClaimController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->can('reimbursements.view') || $user->can('reimbursements.view_own'), 403);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in(array_map(fn (ReimbursementClaimStatus $status): string => $status->value, ReimbursementClaimStatus::cases()))],
        ]);
        $claims = ReimbursementClaim::query()->with(['claimant:id,name', 'latestSubmission.items'])
            ->when(! $user->can('reimbursements.view'), fn ($query) => $query->where('claimant_user_id', $user->id))
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['search'] ?? null, fn ($query, string $search) => $query->where('number', 'like', '%'.$search.'%'))
            ->latest('created_at')->latest('id')
            ->paginate(15)->withQueryString();
        $claims->getCollection()->each(function (ReimbursementClaim $claim): void {
            $total = BigDecimal::zero()->toScale(2);
            foreach ($claim->latestSubmission?->items ?? [] as $item) {
                $total = $total->plus(BigDecimal::of($item->amount))->toScale(2);
            }
            $claim->setAttribute('requested_total', (string) $total);
        });

        return view('reimbursements.index', [
            'claims' => $claims,
            'filters' => $filters,
            'isFinance' => $user->can('reimbursements.view'),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('reimbursements.create');
        abort_unless($request->user()->hasRole('driver'), 403);

        return view('reimbursements.create', $this->formData() + ['claim' => null, 'submissionKey' => (string) Str::uuid7()]);
    }

    public function store(SubmitReimbursementClaimRequest $request, ReimbursementClaimWorkflow $workflow): RedirectResponse
    {
        $claim = $workflow->submit(null, $request->user(), $request->validated());

        return redirect()->route('reimbursements.show', $claim)->with('status', 'Pengajuan reimburse dikirim untuk pemeriksaan.');
    }

    public function show(Request $request, ReimbursementClaim $reimbursementClaim, ReimbursementClaimWorkflow $workflow): View
    {
        $this->authorizeClaimView($request, $reimbursementClaim);
        $claim = $reimbursementClaim->load([
            'claimant:id,name',
            'submissions.submitter:id,name', 'submissions.reviewer:id,name',
            'submissions.items.category:id,name', 'submissions.items.subcategory:id,name',
            'submissions.items.activity:id,name', 'submissions.items.vendor:id,name',
            'submissions.items.attachments.uploader:id,name',
            'payments.sourceCashAccount:id,name', 'payments.poster:id,name', 'payments.replacements',
        ]);
        $latestSubmission = $claim->submissions->sortByDesc('revision_number')->first();
        $approvedSubmission = $claim->submissions->firstWhere('status', ReimbursementClaimStatus::Approved->value);
        $requestedTotal = $latestSubmission ? (string) $workflow->submissionTotal($latestSubmission) : '0.00';
        $approvedTotal = $approvedSubmission ? (string) $workflow->submissionTotal($approvedSubmission) : '0.00';
        $paidTotal = (string) $workflow->paidTotal($claim);
        $accounts = $request->user()->can('reimbursements.pay')
            ? CashAccount::query()->where('is_active', true)->orderBy('name')->get()
            : collect();
        $accounts->each(fn (CashAccount $account) => $account->setAttribute('display_balance', $account->ledgerBalance()));
        $statusLabels = [
            'submitted' => 'Menunggu pemeriksaan', 'revision_requested' => 'Perlu perbaikan', 'approved' => 'Disetujui',
            'partially_paid' => 'Dibayar sebagian', 'paid' => 'Dibayar', 'rejected' => 'Ditolak',
        ];

        return view('reimbursements.show', compact('claim', 'latestSubmission', 'requestedTotal', 'approvedTotal', 'paidTotal', 'accounts', 'statusLabels') + [
            'canReview' => $request->user()->hasRole('keuangan_sarpras') && $request->user()->can('reimbursements.review')
                && (int) $claim->claimant_user_id !== (int) $request->user()->id
                && $latestSubmission?->status === ReimbursementClaimStatus::Submitted->value,
            'canPay' => $request->user()->hasRole('keuangan_sarpras') && $request->user()->can('reimbursements.pay')
                && $request->user()->can('transactions.post')
                && (int) $claim->claimant_user_id !== (int) $request->user()->id
                && in_array($claim->status, [ReimbursementClaimStatus::Approved->value, ReimbursementClaimStatus::PartiallyPaid->value], true),
            'canCorrectPayment' => $request->user()->hasRole('keuangan_sarpras') && $request->user()->can('reimbursements.pay') && $request->user()->can('transactions.correct')
                && (int) $claim->claimant_user_id !== (int) $request->user()->id,
            'paymentKey' => (string) Str::uuid7(),
        ]);
    }

    public function revise(Request $request, ReimbursementClaim $reimbursementClaim): View
    {
        $this->authorizeClaimView($request, $reimbursementClaim);
        abort_unless((int) $reimbursementClaim->claimant_user_id === (int) $request->user()->id
            && $reimbursementClaim->status === ReimbursementClaimStatus::RevisionRequested->value, 404);

        return view('reimbursements.create', $this->formData() + [
            'claim' => $reimbursementClaim->load('latestSubmission.items'),
            'submissionKey' => (string) Str::uuid7(),
        ]);
    }

    public function resubmit(SubmitReimbursementClaimRequest $request, ReimbursementClaim $reimbursementClaim, ReimbursementClaimWorkflow $workflow): RedirectResponse
    {
        $claim = $workflow->submit($reimbursementClaim, $request->user(), $request->validated());

        return redirect()->route('reimbursements.show', $claim)->with('status', 'Perbaikan reimburse dikirim ulang untuk pemeriksaan.');
    }

    public function review(ReviewReimbursementClaimRequest $request, ReimbursementClaim $reimbursementClaim, ReimbursementClaimWorkflow $workflow): RedirectResponse
    {
        $workflow->review($reimbursementClaim, $request->user(), $request->validated('decision'), $request->validated('reason'));

        return redirect()->route('reimbursements.show', $reimbursementClaim)->with('status', 'Pemeriksaan reimburse berhasil dicatat.');
    }

    public function pay(PayReimbursementClaimRequest $request, ReimbursementClaim $reimbursementClaim, ReimbursementClaimWorkflow $workflow): RedirectResponse
    {
        $workflow->pay($reimbursementClaim, $request->user(), $request->validated());

        return redirect()->route('reimbursements.show', $reimbursementClaim)->with('status', 'Pembayaran reimburse dicatat sebagai kas keluar.');
    }

    public function correctPayment(CorrectReimbursementPaymentRequest $request, ReimbursementClaim $reimbursementClaim, Transaction $paymentTransaction, ReimbursementClaimWorkflow $workflow): RedirectResponse
    {
        $workflow->correctPayment($reimbursementClaim, $paymentTransaction, $request->user(), $request->validated());

        return redirect()->route('reimbursements.show', $reimbursementClaim)->with('status', 'Pembayaran dikoreksi dengan reversal dan transaksi pengganti.');
    }

    public function attachment(Request $request, ReimbursementClaim $reimbursementClaim, ReimbursementClaimAttachment $attachment): StreamedResponse|Response
    {
        $this->authorizeClaimView($request, $reimbursementClaim);
        abort_unless((int) $attachment->item->submission->reimbursement_claim_id === (int) $reimbursementClaim->id, 404);
        abort_unless(Storage::disk($attachment->disk)->exists($attachment->path), 404);

        return Storage::disk($attachment->disk)->response($attachment->path, $attachment->original_name, [
            'Content-Type' => $attachment->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }

    private function authorizeClaimView(Request $request, ReimbursementClaim $claim): void
    {
        abort_unless($request->user()->can('reimbursements.view')
            || ($request->user()->can('reimbursements.view_own') && (int) $claim->claimant_user_id === (int) $request->user()->id), 403);
    }

    /** @return array<string, mixed> */
    private function formData(): array
    {
        return [
            'categories' => Category::query()->where('is_active', true)->with(['subcategories' => fn ($query) => $query->where('is_active', true)])->orderBy('name')->get(),
            'activities' => Activity::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'vendors' => Vendor::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'subcategories' => Subcategory::query()->where('is_active', true)->orderBy('name')->get(['id', 'category_id', 'name']),
        ];
    }
}
