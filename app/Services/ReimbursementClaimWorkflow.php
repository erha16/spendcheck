<?php

namespace App\Services;

use App\Models\CashAccount;
use App\Models\CashMovement;
use App\Models\ReimbursementClaim;
use App\Models\ReimbursementClaimItem;
use App\Models\ReimbursementClaimStatus;
use App\Models\ReimbursementClaimSubmission;
use App\Models\Transaction;
use App\Models\TransactionRevision;
use App\Models\User;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class ReimbursementClaimWorkflow
{
    /** @var list<string> */
    private array $storedPaths = [];

    public function __construct(
        private AuditLogger $auditLogger,
    ) {}

    /** @param array<string, mixed> $data */
    public function submit(?ReimbursementClaim $claim, User $actor, array $data): ReimbursementClaim
    {
        $this->storedPaths = [];

        try {
            return DB::transaction(function () use ($claim, $actor, $data): ReimbursementClaim {
                $existing = ReimbursementClaimSubmission::query()->where('submission_key', $data['submission_key'])->first();
                if ($existing !== null) {
                    if ((int) $existing->submitted_by !== (int) $actor->id
                        || ($claim !== null && (int) $existing->reimbursement_claim_id !== (int) $claim->id)) {
                        throw ValidationException::withMessages(['submission_key' => 'Kunci pengajuan sudah digunakan.']);
                    }

                    return $existing->claim;
                }

                if ($claim === null) {
                    $claim = ReimbursementClaim::create([
                        'claimant_user_id' => $actor->id,
                        'status' => ReimbursementClaimStatus::Submitted->value,
                    ]);
                    $revisionNumber = 1;
                } else {
                    $claim = ReimbursementClaim::query()->lockForUpdate()->findOrFail($claim->id);
                    if ((int) $claim->claimant_user_id !== (int) $actor->id
                        || $claim->status !== ReimbursementClaimStatus::RevisionRequested->value) {
                        throw ValidationException::withMessages(['claim' => 'Pengajuan ini tidak menunggu perbaikan.']);
                    }
                    $revisionNumber = ((int) $claim->submissions()->max('revision_number')) + 1;
                }

                $submittedAt = now();
                $submission = $claim->submissions()->create([
                    'revision_number' => $revisionNumber,
                    'status' => ReimbursementClaimStatus::Submitted->value,
                    'submission_key' => $data['submission_key'],
                    'notes' => $data['notes'] ?? null,
                    'submitted_by' => $actor->id,
                    'submitted_at' => $submittedAt,
                ]);
                $total = BigDecimal::zero()->toScale(2);

                foreach ($data['items'] as $itemData) {
                    $amount = BigDecimal::of($itemData['amount'])->toScale(2);
                    $total = $total->plus($amount)->toScale(2);
                    $item = $submission->items()->create([
                        'occurred_at' => $itemData['occurred_at'],
                        'description' => $itemData['description'],
                        'category_id' => $itemData['category_id'],
                        'subcategory_id' => $itemData['subcategory_id'] ?? null,
                        'activity_id' => $itemData['activity_id'] ?? null,
                        'vendor_id' => $itemData['vendor_id'] ?? null,
                        'amount' => (string) $amount,
                    ]);
                    $this->storeAttachments($item, $itemData['attachments'], $actor);
                }

                $oldStatus = $claim->status;
                $claim->forceFill(['status' => ReimbursementClaimStatus::Submitted->value])->save();
                $this->auditLogger->record(
                    $revisionNumber === 1 ? 'reimbursement_claim_submitted' : 'reimbursement_claim_resubmitted',
                    'reimbursements',
                    $revisionNumber === 1 ? 'Pengajuan reimburse dikirim untuk pemeriksaan.' : 'Perbaikan pengajuan reimburse dikirim ulang.',
                    $submission,
                    null,
                    [
                        'claim_id' => $claim->id,
                        'claim_number' => $claim->number,
                        'revision_number' => $revisionNumber,
                        'item_count' => count($data['items']),
                        'requested_total' => (string) $total,
                        'status' => $submission->status,
                    ],
                    $actor->id,
                );
                if ($oldStatus !== $claim->status) {
                    $this->auditLogger->record(
                        'reimbursement_claim_status_changed',
                        'reimbursements',
                        'Status pengajuan reimburse diperbarui.',
                        $claim,
                        ['status' => $oldStatus],
                        ['status' => $claim->status],
                        $actor->id,
                    );
                }

                return $claim->fresh();
            });
        } catch (Throwable $exception) {
            $this->deleteStoredFiles();
            throw $exception;
        }
    }

    public function review(ReimbursementClaim $claim, User $reviewer, string $decision, ?string $reason): ReimbursementClaim
    {
        return DB::transaction(function () use ($claim, $reviewer, $decision, $reason): ReimbursementClaim {
            $lockedClaim = ReimbursementClaim::query()->lockForUpdate()->findOrFail($claim->id);
            $submission = $lockedClaim->submissions()->latest('revision_number')->lockForUpdate()->firstOrFail();
            if ($submission->status !== ReimbursementClaimStatus::Submitted->value) {
                throw ValidationException::withMessages(['claim' => 'Pengajuan ini sudah diperiksa.']);
            }
            if ((int) $lockedClaim->claimant_user_id === (int) $reviewer->id) {
                abort(403, 'Pengaju tidak dapat memeriksa klaimnya sendiri.');
            }
            if (! in_array($decision, [ReimbursementClaimStatus::Approved->value, ReimbursementClaimStatus::RevisionRequested->value, ReimbursementClaimStatus::Rejected->value], true)) {
                throw ValidationException::withMessages(['decision' => 'Keputusan pemeriksaan tidak valid.']);
            }
            if ($decision !== ReimbursementClaimStatus::Approved->value && blank($reason)) {
                throw ValidationException::withMessages(['reason' => 'Alasan wajib diisi untuk meminta perbaikan atau menolak klaim.']);
            }

            $previousStatus = $lockedClaim->status;
            $reviewedAt = now();
            $submission->forceFill([
                'status' => $decision,
                'review_reason' => $reason,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => $reviewedAt,
            ])->save();
            $lockedClaim->forceFill(['status' => $decision])->save();
            $this->auditLogger->record(
                'reimbursement_claim_'.$decision,
                'reimbursements',
                'Keputusan pemeriksaan pengajuan reimburse dicatat.',
                $submission,
                ['status' => ReimbursementClaimStatus::Submitted->value],
                ['status' => $decision, 'reason' => $reason, 'reviewer_id' => $reviewer->id],
                $reviewer->id,
            );
            $this->auditLogger->record(
                'reimbursement_claim_status_changed',
                'reimbursements',
                'Status pengajuan reimburse diperbarui setelah pemeriksaan.',
                $lockedClaim,
                ['status' => $previousStatus],
                ['status' => $decision],
                $reviewer->id,
            );

            return $lockedClaim->fresh(['latestSubmission.items']);
        });
    }

    /** @param array{payment_key: string, amount: string, occurred_at: string, cash_account_id: int} $data */
    public function pay(ReimbursementClaim $claim, User $actor, array $data): Transaction
    {
        return DB::transaction(function () use ($claim, $actor, $data): Transaction {
            $existing = $this->existingPayment($data['payment_key'], $claim, $actor, expectNoReversal: true);
            if ($existing !== null) {
                return $existing;
            }

            $lockedClaim = ReimbursementClaim::query()->lockForUpdate()->findOrFail($claim->id);
            $existing = $this->existingPayment($data['payment_key'], $lockedClaim, $actor, lockForUpdate: true, expectNoReversal: true);
            if ($existing !== null) {
                return $existing;
            }

            $submission = $lockedClaim->submissions()->where('status', ReimbursementClaimStatus::Approved->value)
                ->latest('revision_number')->lockForUpdate()->first();
            if ($submission === null || ! in_array($lockedClaim->status, [ReimbursementClaimStatus::Approved->value, ReimbursementClaimStatus::PartiallyPaid->value], true)) {
                throw ValidationException::withMessages(['claim' => 'Klaim harus disetujui sebelum dibayar.']);
            }

            $approvedTotal = $this->submissionTotal($submission);
            $paidTotal = $this->paidTotal($lockedClaim);
            $amount = BigDecimal::of($data['amount'])->toScale(2);
            $outstanding = $approvedTotal->minus($paidTotal)->toScale(2);
            if ($amount->isGreaterThan($outstanding)) {
                throw ValidationException::withMessages(['amount' => 'Jumlah pembayaran melebihi sisa reimburse.']);
            }

            $account = CashAccount::query()->lockForUpdate()->findOrFail($data['cash_account_id']);
            if (! $account->is_active) {
                throw ValidationException::withMessages(['cash_account_id' => 'Akun kas harus aktif.']);
            }
            if (BigDecimal::of($account->ledgerBalance())->toScale(2)->isLessThan($amount)) {
                throw ValidationException::withMessages(['cash_account_id' => 'Saldo akun kas tidak mencukupi.']);
            }

            $occurredAt = CarbonImmutable::createFromFormat('Y-m-d\\TH:i', $data['occurred_at']);
            $createdAt = now();
            $transaction = new Transaction;
            $transaction->forceFill([
                'type' => 'reimburse_pay',
                'occurred_at' => $occurredAt,
                'description' => 'Pembayaran reimburse '.$lockedClaim->number,
                'responsible_user_id' => $lockedClaim->claimant_user_id,
                'created_by' => $actor->id,
                'payment_method_id' => null,
                'source_cash_account_id' => $account->id,
                'destination_cash_account_id' => null,
                'vendor_id' => null,
                'fund_source_id' => null,
                'operational_advance_id' => null,
                'reimbursement_claim_id' => $lockedClaim->id,
                'reimbursement_payment_key' => $data['payment_key'],
                'total_amount' => (string) $amount,
                'status' => 'posted',
                'posted_by' => $actor->id,
                'posted_at' => $createdAt,
            ])->save();
            CashMovement::create([
                'cash_account_id' => $account->id,
                'transaction_id' => $transaction->id,
                'kind' => 'reimburse_pay',
                'direction' => 'out',
                'amount' => (string) $amount,
                'idempotency_key' => 'reimbursement-payout:'.$transaction->public_id,
                'occurred_at' => $occurredAt,
                'recorded_at' => $createdAt,
                'created_by' => $actor->id,
            ]);

            $newPaidTotal = $paidTotal->plus($amount)->toScale(2);
            $newStatus = $newPaidTotal->compareTo($approvedTotal) === 0
                ? ReimbursementClaimStatus::Paid->value
                : ReimbursementClaimStatus::PartiallyPaid->value;
            $oldStatus = $lockedClaim->status;
            $lockedClaim->forceFill(['status' => $newStatus])->save();
            $this->auditLogger->record(
                'reimbursement_claim_paid',
                'reimbursements',
                'Pembayaran reimburse dicatat sebagai kas keluar.',
                $transaction,
                null,
                [
                    'claim_id' => $lockedClaim->id,
                    'claim_number' => $lockedClaim->number,
                    'amount' => (string) $amount,
                    'cash_account_id' => $account->id,
                    'transaction_number' => $transaction->number,
                ],
                $actor->id,
            );
            $this->auditLogger->record(
                'reimbursement_claim_status_changed', 'reimbursements', 'Status reimburse diperbarui setelah pembayaran.', $lockedClaim,
                ['status' => $oldStatus], ['status' => $newStatus, 'paid_total' => (string) $newPaidTotal], $actor->id,
            );

            return $transaction->fresh(['movements', 'sourceCashAccount']);
        });
    }

    /** @param array{payment_key: string, amount: string, occurred_at: string, cash_account_id: int, reason: string} $data */
    public function correctPayment(ReimbursementClaim $claim, Transaction $payment, User $actor, array $data): Transaction
    {
        return DB::transaction(function () use ($claim, $payment, $actor, $data): Transaction {
            $existing = $this->existingPayment($data['payment_key'], $claim, $actor, $payment->id);
            if ($existing !== null) {
                return $existing;
            }

            $lockedClaim = ReimbursementClaim::query()->lockForUpdate()->findOrFail($claim->id);
            $existing = $this->existingPayment($data['payment_key'], $lockedClaim, $actor, $payment->id, lockForUpdate: true);
            if ($existing !== null) {
                return $existing;
            }

            $original = Transaction::query()->lockForUpdate()->findOrFail($payment->id);
            if ((int) $original->reimbursement_claim_id !== (int) $lockedClaim->id || $original->type !== 'reimburse_pay'
                || $original->status !== 'posted' || $original->replacements()->exists()
                || (int) $lockedClaim->claimant_user_id === (int) $actor->id) {
                throw ValidationException::withMessages(['payment' => 'Pembayaran ini sudah dikoreksi atau tidak terkait dengan pengajuan tersebut.']);
            }

            $movement = $original->movements()->where('kind', 'reimburse_pay')->lockForUpdate()->first();
            if ($movement === null || $movement->reversals()->exists()) {
                throw ValidationException::withMessages(['payment' => 'Catatan kas pembayaran tidak konsisten atau sudah dibalik.']);
            }
            $accountIds = collect([$movement->cash_account_id, $data['cash_account_id']])->map(fn ($id): int => (int) $id)->unique()->sort()->values();
            $accounts = CashAccount::query()->whereIn('id', $accountIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $account = $accounts->get((int) $data['cash_account_id']);
            abort_if($account === null, 404);
            if (! $account->is_active) {
                throw ValidationException::withMessages(['cash_account_id' => 'Akun kas harus aktif.']);
            }

            $correctedAt = now();
            CashMovement::create([
                'cash_account_id' => $movement->cash_account_id,
                'transaction_id' => $original->id,
                'kind' => 'reversal',
                'direction' => 'in',
                'amount' => $movement->amount,
                'idempotency_key' => 'reimbursement-payment-reversal:'.$movement->public_id,
                'occurred_at' => $movement->occurred_at,
                'recorded_at' => $correctedAt,
                'created_by' => $actor->id,
                'reversal_of_id' => $movement->id,
            ]);
            $original->forceFill(['status' => 'reversed'])->save();

            $amount = BigDecimal::of($data['amount'])->toScale(2);
            $approvedSubmission = $lockedClaim->submissions()->where('status', ReimbursementClaimStatus::Approved->value)->latest('revision_number')->firstOrFail();
            $approvedTotal = $this->submissionTotal($approvedSubmission);
            $otherPaidTotal = $this->paidTotal($lockedClaim->fresh());
            $outstanding = $approvedTotal->minus($otherPaidTotal)->toScale(2);
            if ($amount->isGreaterThan($outstanding)) {
                throw ValidationException::withMessages(['amount' => 'Jumlah pengganti melebihi sisa reimburse yang belum dibayar.']);
            }
            $balance = BigDecimal::of($account->ledgerBalance())->toScale(2);
            if ($balance->isLessThan($amount)) {
                throw ValidationException::withMessages(['cash_account_id' => 'Saldo akun kas tidak mencukupi untuk pembayaran pengganti.']);
            }

            $occurredAt = CarbonImmutable::createFromFormat('Y-m-d\\TH:i', $data['occurred_at']);
            $replacement = new Transaction;
            $replacement->forceFill([
                'type' => 'reimburse_pay',
                'occurred_at' => $occurredAt,
                'description' => 'Pembayaran reimburse '.$lockedClaim->number,
                'responsible_user_id' => $lockedClaim->claimant_user_id,
                'created_by' => $actor->id,
                'payment_method_id' => null,
                'source_cash_account_id' => $account->id,
                'destination_cash_account_id' => null,
                'vendor_id' => null,
                'fund_source_id' => null,
                'operational_advance_id' => null,
                'reimbursement_claim_id' => $lockedClaim->id,
                'reimbursement_payment_key' => $data['payment_key'],
                'total_amount' => (string) $amount,
                'status' => 'posted',
                'posted_by' => $actor->id,
                'posted_at' => $correctedAt,
                'reversal_of_id' => $original->id,
            ])->save();
            CashMovement::create([
                'cash_account_id' => $account->id,
                'transaction_id' => $replacement->id,
                'kind' => 'reimburse_pay',
                'direction' => 'out',
                'amount' => (string) $amount,
                'idempotency_key' => 'reimbursement-payout:'.$replacement->public_id,
                'occurred_at' => $occurredAt,
                'recorded_at' => $correctedAt,
                'created_by' => $actor->id,
            ]);

            $paidTotal = $this->paidTotal($lockedClaim->fresh());
            $newStatus = $paidTotal->compareTo($approvedTotal) >= 0 ? ReimbursementClaimStatus::Paid->value
                : ($paidTotal->isGreaterThan('0') ? ReimbursementClaimStatus::PartiallyPaid->value : ReimbursementClaimStatus::Approved->value);
            $oldStatus = $lockedClaim->status;
            $lockedClaim->forceFill(['status' => $newStatus])->save();
            $before = ['number' => $original->number, 'amount' => (string) $original->total_amount, 'occurred_at' => $original->occurred_at->toISOString(), 'cash_account_id' => $movement->cash_account_id];
            $after = ['number' => $replacement->number, 'amount' => (string) $replacement->total_amount, 'occurred_at' => $replacement->occurred_at->toISOString(), 'cash_account_id' => $account->id];
            $revision = TransactionRevision::create([
                'transaction_id' => $original->id,
                'replacement_transaction_id' => $replacement->id,
                'revision_number' => ((int) $original->revisions()->max('revision_number')) + 1,
                'reason' => $data['reason'],
                'before_values' => $before,
                'after_values' => $after,
                'corrected_by' => $actor->id,
                'corrected_at' => $correctedAt,
            ]);
            $this->auditLogger->record('reimbursement_payment_corrected', 'reimbursements', 'Pembayaran reimburse dikoreksi menggunakan reversal dan pengganti.', $original,
                $before, [...$after, 'reason' => $data['reason'], 'replacement_transaction_id' => $replacement->id, 'revision_id' => $revision->id], $actor->id);
            if ($newStatus !== $oldStatus) {
                $this->auditLogger->record('reimbursement_claim_status_changed', 'reimbursements', 'Status reimburse diperbarui setelah koreksi pembayaran.', $lockedClaim,
                    ['status' => $oldStatus], ['status' => $newStatus, 'paid_total' => (string) $paidTotal], $actor->id);
            }

            return $replacement->fresh(['movements', 'sourceCashAccount', 'reversalOf']);
        });
    }

    public function submissionTotal(ReimbursementClaimSubmission $submission): BigDecimal
    {
        $total = BigDecimal::zero()->toScale(2);
        foreach ($submission->items()->pluck('amount') as $amount) {
            $total = $total->plus(BigDecimal::of((string) $amount))->toScale(2);
        }

        return $total;
    }

    public function paidTotal(ReimbursementClaim $claim): BigDecimal
    {
        $total = BigDecimal::zero()->toScale(2);
        foreach ($claim->payments()->where('status', 'posted')->pluck('total_amount') as $amount) {
            $total = $total->plus(BigDecimal::of((string) $amount))->toScale(2);
        }

        return $total;
    }

    private function existingPayment(
        string $paymentKey,
        ReimbursementClaim $claim,
        User $actor,
        ?int $reversalOfId = null,
        bool $lockForUpdate = false,
        bool $expectNoReversal = false,
    ): ?Transaction {
        $query = Transaction::query()->where('reimbursement_payment_key', $paymentKey);
        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        $existing = $query->first();
        if ($existing === null) {
            return null;
        }

        if ((int) $existing->created_by !== (int) $actor->id
            || (int) $existing->reimbursement_claim_id !== (int) $claim->id
            || $existing->type !== 'reimburse_pay'
            || ($expectNoReversal && $existing->reversal_of_id !== null)
            || ($reversalOfId !== null && (int) $existing->reversal_of_id !== $reversalOfId)) {
            throw ValidationException::withMessages(['payment_key' => $reversalOfId === null
                ? 'Kunci pembayaran sudah digunakan.'
                : 'Kunci koreksi sudah digunakan.']);
        }

        return $existing;
    }

    /** @param list<UploadedFile> $files */
    private function storeAttachments(ReimbursementClaimItem $item, array $files, User $actor): void
    {
        foreach ($files as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }
            $path = $file->store('reimbursements/'.$item->submission->claim->public_id.'/items/'.$item->id, 'local');
            if (! is_string($path)) {
                throw ValidationException::withMessages(['items' => 'Bukti reimburse gagal disimpan.']);
            }
            $this->storedPaths[] = $path;
            $item->attachments()->create([
                'original_name' => basename($file->getClientOriginalName()),
                'disk' => 'local',
                'path' => $path,
                'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
                'size_bytes' => $file->getSize(),
                'checksum' => hash_file('sha256', $file->getRealPath()) ?: null,
                'uploaded_by' => $actor->id,
            ]);
        }
    }

    private function deleteStoredFiles(): void
    {
        if ($this->storedPaths !== []) {
            Storage::disk('local')->delete($this->storedPaths);
        }
    }
}
