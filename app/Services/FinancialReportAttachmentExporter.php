<?php

namespace App\Services;

use App\Models\AdvanceAttachment;
use App\Models\AdvanceSettlementAttachment;
use App\Models\AdvanceSettlementItem;
use App\Models\OperationalAdvance;
use App\Models\ReimbursementClaimAttachment;
use App\Models\ReimbursementClaimItem;
use App\Models\Transaction;
use App\Models\TransactionAttachment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Storage;

class FinancialReportAttachmentExporter
{
    /** @param list<list<mixed>> $rows
     * @param  array{date_from: string, date_to: string}  $filters
     * @return array{rows: list<list<mixed>>, attachments: list<array<string, mixed>>, warnings: list<string>}
     */
    public function collect(User $user, array $rows, array $filters): array
    {
        $transactionNumbers = [];
        $advanceNumbers = [];
        $settlementKeys = [];
        $settlementItemIds = [];
        $reimbursementNumbers = [];
        $reimbursementItemIds = [];

        foreach (array_slice($rows, 1) as $row) {
            $reference = trim((string) ($row[3] ?? ''));
            if ($reference === '') {
                continue;
            }
            if (in_array($row[0] ?? '', ['Arus kas'], true) || (($row[0] ?? '') === 'Realisasi beban' && ($row[2] ?? '') === 'expense')) {
                $transactionNumbers[$reference] = true;
            }
            if (in_array($row[0] ?? '', ['Kewajiban bon'], true)
                || (($row[0] ?? '') === 'Realisasi beban' && in_array($row[2] ?? '', ['advance_settlement', 'advance_adjustment'], true))) {
                $advanceNumbers[$reference] = true;
            }
            if (($row[0] ?? '') === 'Realisasi beban' && in_array($row[2] ?? '', ['advance_settlement', 'advance_adjustment'], true)) {
                if (is_numeric($row[16] ?? null)) {
                    $settlementItemIds[(int) $row[16]] = true;
                } else {
                    $settlementKeys[$this->settlementKey($reference, $row[1] ?? '', (string) ($row[4] ?? ''), $this->amountValue($row[10] ?? ''))] = true;
                }
            }
            if (($row[0] ?? '') === 'Realisasi beban' && ($row[2] ?? '') === 'reimbursement') {
                $reimbursementNumbers[$reference] = true;
                if (is_numeric($row[16] ?? null)) {
                    $reimbursementItemIds[(int) $row[16]] = true;
                }
            }
        }

        $transactionAttachments = collect();
        if ($user->can('transactions.view') && $transactionNumbers !== []) {
            $transactionRelations = [
                'responsibleUser:id,name', 'sourceCashAccount:id,name', 'destinationCashAccount:id,name',
                'attachments' => fn ($query) => $query->orderBy('id'),
            ];
            if ($user->can('operational_advances.report') || $user->can('operational_advances.view') || $user->can('operational_advances.view_own')) {
                $transactionRelations['operationalAdvance'] = fn ($query) => $query->select(['id', 'number']);
            }
            if ($user->can('reimbursements.report') || $user->can('reimbursements.view') || $user->can('reimbursements.view_own')) {
                $transactionRelations['reimbursementClaim'] = fn ($query) => $query->select(['id', 'number']);
            }
            foreach (array_chunk(array_keys($transactionNumbers), 300) as $numberChunk) {
                $transactions = Transaction::query()
                    ->whereIn('number', $numberChunk)
                    ->when($user->hasRole('petugas_sarpras'), fn ($query) => $query->where('created_by', $user->id))
                    ->with($transactionRelations)
                    ->get(['id', 'number', 'type', 'occurred_at', 'description', 'total_amount', 'responsible_user_id', 'source_cash_account_id', 'destination_cash_account_id', 'operational_advance_id', 'reimbursement_claim_id']);

                foreach ($transactions as $transaction) {
                    foreach ($transaction->attachments as $attachment) {
                        $transactionAttachments->push($this->entry($attachment, [
                            'transaction_number' => $transaction->number,
                            'date' => $transaction->occurred_at,
                            'description' => $transaction->description,
                            'amount' => (string) $transaction->total_amount,
                            'responsible' => $transaction->responsibleUser?->name,
                            'cash_account' => implode(' / ', array_filter([$transaction->sourceCashAccount?->name, $transaction->destinationCashAccount?->name])),
                            'transaction_type' => $transaction->type,
                            'advance_number' => $transaction->relationLoaded('operationalAdvance') ? $transaction->operationalAdvance?->number : null,
                            'reimbursement_number' => $transaction->relationLoaded('reimbursementClaim') ? $transaction->reimbursementClaim?->number : null,
                            'row_key' => 'transaction:'.$transaction->number,
                        ]));
                    }
                }
            }
        }

        $advanceAttachments = collect();
        $settlementAttachments = collect();
        $reimbursementAttachments = collect();
        $canViewAdvances = $user->can('operational_advances.report') || $user->can('operational_advances.view');
        $canViewOwnAdvances = $user->can('operational_advances.view_own');
        if (($canViewAdvances || $canViewOwnAdvances) && $advanceNumbers !== []) {
            foreach (array_chunk(array_keys($advanceNumbers), 300) as $numberChunk) {
                $advances = OperationalAdvance::query()
                    ->whereIn('number', $numberChunk)
                    ->when(! $canViewAdvances, fn ($query) => $query->where(fn ($scope) => $scope->where('requester_user_id', $user->id)->orWhere('responsible_user_id', $user->id)))
                    ->with(['responsibleUser:id,name', 'attachments' => fn ($query) => $query->orderBy('id')])
                    ->get(['id', 'number', 'created_at', 'purpose', 'requested_amount', 'responsible_user_id']);

                foreach ($advances as $advance) {
                    foreach ($advance->attachments as $attachment) {
                        $advanceAttachments->push($this->entry($attachment, [
                            'transaction_number' => $advance->number,
                            'date' => $advance->created_at,
                            'description' => $advance->purpose,
                            'amount' => (string) $advance->requested_amount,
                            'responsible' => $advance->responsibleUser?->name,
                            'row_key' => 'advance:'.$advance->number,
                        ]));
                    }
                }
            }

            if ($canViewAdvances || $canViewOwnAdvances) {
                $numbers = array_keys($advanceNumbers);
                foreach (array_chunk($numbers, 300) as $numberChunk) {
                    AdvanceSettlementItem::query()
                        ->where('review_status', 'accepted')
                        ->when($settlementItemIds !== [], fn ($query) => $query->whereIn('id', array_keys($settlementItemIds)))
                        ->whereBetween('occurred_at', [$filters['date_from'].' 00:00:00', $filters['date_to'].' 23:59:59'])
                        ->whereHas('settlement.operationalAdvance', function ($query) use ($numberChunk, $user, $canViewAdvances): void {
                            $query->whereIn('number', $numberChunk)
                                ->when(! $canViewAdvances, fn ($scope) => $scope->where(fn ($own) => $own->where('requester_user_id', $user->id)->orWhere('responsible_user_id', $user->id)));
                        })
                        ->with(['attachments', 'settlement.operationalAdvance.responsibleUser:id,name'])
                        ->orderBy('id')->lazyById(100)
                        ->each(function (AdvanceSettlementItem $item) use ($settlementKeys, $settlementItemIds, $settlementAttachments): void {
                            $advance = $item->settlement?->operationalAdvance;
                            $key = $settlementItemIds !== []
                                ? 'settlement-item:'.$item->id
                                : 'settlement:'.$this->settlementKey($advance?->number ?? '', $item->occurred_at, $item->description, (string) $item->amount);
                            if (! $advance || ($settlementKeys !== [] && ! isset($settlementKeys[$this->settlementKey($advance->number, $item->occurred_at, $item->description, (string) $item->amount)]))) {
                                return;
                            }
                            foreach ($item->attachments as $attachment) {
                                $settlementAttachments->push($this->entry($attachment, [
                                    'transaction_number' => $advance->number,
                                    'date' => $item->occurred_at,
                                    'description' => $item->description,
                                    'amount' => (string) $item->amount,
                                    'responsible' => $advance->responsibleUser?->name,
                                    'row_key' => $key,
                                ]));
                            }
                        });
                }
            }
        }

        $canViewReimbursements = $user->can('reimbursements.report') || $user->can('reimbursements.view');
        $canViewOwnReimbursements = $user->can('reimbursements.view_own');
        if (($canViewReimbursements || $canViewOwnReimbursements) && $reimbursementNumbers !== []) {
            foreach (array_chunk(array_keys($reimbursementNumbers), 300) as $numberChunk) {
                $query = ReimbursementClaimItem::query()
                    ->when($reimbursementItemIds !== [], fn ($query) => $query->whereIn('id', array_keys($reimbursementItemIds)))
                    ->whereBetween('occurred_at', [$filters['date_from'].' 00:00:00', $filters['date_to'].' 23:59:59'])
                    ->whereHas('submission', fn ($submissions) => $submissions->where('status', 'approved'))
                    ->whereHas('submission.claim', fn ($claims) => $claims->whereIn('number', $numberChunk)
                        ->when(! $canViewReimbursements, fn ($scope) => $scope->where('claimant_user_id', $user->id)))
                    ->with(['attachments', 'submission.claim.claimant:id,name'])
                    ->orderBy('id');
                foreach ($query->lazyById(100) as $item) {
                    $claim = $item->submission?->claim;
                    if (! $claim) {
                        continue;
                    }
                    foreach ($item->attachments as $attachment) {
                        $reimbursementAttachments->push($this->entry($attachment, [
                            'transaction_number' => $claim->number,
                            'date' => $item->occurred_at,
                            'description' => $item->description,
                            'amount' => (string) $item->amount,
                            'responsible' => $claim->claimant?->name,
                            'row_key' => $reimbursementItemIds !== []
                                ? 'reimbursement-item:'.$item->id
                                : 'reimbursement:'.$this->settlementKey($claim->number, $item->occurred_at, $item->description, (string) $item->amount),
                        ]));
                    }
                }
            }
        }

        $byRowKey = $transactionAttachments->concat($advanceAttachments)->concat($settlementAttachments)->concat($reimbursementAttachments)->groupBy('row_key');
        $unique = [];
        $mappedIdentities = [];
        $transactionNumbersWithEvidence = [];
        $warnings = [];
        foreach ($rows as $index => &$row) {
            if ($index === 0) {
                $row = array_pad($row, 15, '');
                $row[15] = 'Referensi lampiran';

                continue;
            }
            $key = match ($row[0] ?? '') {
                'Arus kas' => 'transaction:'.trim((string) ($row[3] ?? '')),
                'Realisasi beban' => ($row[2] ?? '') === 'expense'
                    ? 'transaction:'.trim((string) ($row[3] ?? ''))
                    : (($row[2] ?? '') === 'reimbursement'
                        ? (is_numeric($row[16] ?? null)
                            ? 'reimbursement-item:'.(int) $row[16]
                            : 'reimbursement:'.$this->settlementKey(trim((string) ($row[3] ?? '')), $row[1] ?? '', (string) ($row[4] ?? ''), $this->amountValue($row[10] ?? '')))
                        : (is_numeric($row[16] ?? null)
                            ? 'settlement-item:'.(int) $row[16]
                            : 'settlement:'.$this->settlementKey((string) ($row[3] ?? ''), $row[1] ?? '', (string) ($row[4] ?? ''), $this->amountValue($row[10] ?? '')))),
                'Kewajiban bon' => 'advance:'.trim((string) ($row[3] ?? '')),
                default => '',
            };
            $rowRefs = [];
            foreach ($byRowKey->get($key, collect()) as $attachment) {
                $identity = $attachment['identity'];
                if (! isset($unique[$identity])) {
                    $reference = 'L-'.str_pad((string) (count($unique) + 1), 3, '0', STR_PAD_LEFT);
                    $attachment['reference'] = $reference;
                    $attachment['archive_path'] = 'Lampiran/'.$reference.'/'.$this->safeFilename($attachment['original_name']);
                    $attachment['warning'] = $this->attachmentWarning($attachment);
                    $attachment['available'] = $attachment['warning'] === null
                        || str_starts_with((string) $attachment['warning'], 'format berkas tidak dikenali');
                    $unique[$identity] = $attachment;
                    if ($attachment['warning'] !== null) {
                        $warnings[] = $reference.' ('.$attachment['original_name'].'): '.$attachment['warning'];
                    }
                }
                $rowRefs[] = $unique[$identity]['reference'];
                $mappedIdentities[$identity] = true;
                $transactionNumbersWithEvidence[$unique[$identity]['transaction_number']] = true;
            }
            $row = array_pad($row, 15, '');
            $row[15] = implode(', ', array_values(array_unique($rowRefs)));
        }
        unset($row);

        $unmappedAttachmentCount = count($unique) - count($mappedIdentities);

        return [
            'rows' => $rows,
            'attachments' => array_values($unique),
            'warnings' => array_values(array_unique($warnings)),
            'reconciliation' => [
                'transactions_with_evidence' => count($transactionNumbersWithEvidence),
                'unique_attachments' => count($unique),
                'mapped_attachments' => count($mappedIdentities),
                'unmapped_attachments' => $unmappedAttachmentCount,
            ],
        ];
    }

    private function entry(TransactionAttachment|AdvanceAttachment|AdvanceSettlementAttachment|ReimbursementClaimAttachment $attachment, array $context): array
    {
        [$ownerType, $ownerId] = match (true) {
            $attachment instanceof TransactionAttachment => ['transaction', $attachment->transaction_id],
            $attachment instanceof AdvanceAttachment => ['operational_advance', $attachment->operational_advance_id],
            $attachment instanceof AdvanceSettlementAttachment => ['advance_settlement_item', $attachment->advance_settlement_item_id],
            $attachment instanceof ReimbursementClaimAttachment => ['reimbursement_claim_item', $attachment->reimbursement_claim_item_id],
        };

        return [
            ...$context,
            'identity' => implode(':', [$attachment::class, (string) $attachment->getKey(), $ownerType, (string) $ownerId]),
            'owner_type' => $ownerType,
            'owner_id' => (int) $ownerId,
            'original_name' => $attachment->original_name,
            'disk' => $attachment->disk,
            'path' => $attachment->path,
            'mime_type' => $attachment->mime_type,
            'size_bytes' => $attachment->size_bytes,
            'checksum' => $attachment->checksum,
        ];
    }

    private function settlementKey(string $number, mixed $date, string $description, string $amount): string
    {
        return implode('|', [
            $number,
            CarbonImmutable::parse($date)->format('Y-m-d H:i:s'),
            $description,
            $this->normalizeAmount($amount),
        ]);
    }

    private function normalizeAmount(string $amount): string
    {
        if (! str_contains($amount, '.')) {
            return $amount;
        }

        return rtrim(rtrim($amount, '0'), '.');
    }

    private function amountValue(mixed $amount): string
    {
        return $amount instanceof SpreadsheetNumber ? $amount->value : (string) $amount;
    }

    private function safeFilename(string $filename): string
    {
        $filename = basename(str_replace('\\', '/', $filename));
        $safe = preg_replace('/[^A-Za-z0-9._-]+/', '_', $filename) ?? 'bukti';

        return $safe !== '' ? $safe : 'bukti';
    }

    private function attachmentWarning(array $attachment): ?string
    {
        if ($attachment['disk'] !== 'local') {
            return 'berkas bukan pada penyimpanan privat aplikasi, sehingga tidak disertakan.';
        }

        try {
            $storage = Storage::disk($attachment['disk']);
            if (! $storage->exists($attachment['path'])) {
                return 'berkas sumber tidak ditemukan.';
            }
            if ((int) $storage->size($attachment['path']) !== (int) $attachment['size_bytes']) {
                return 'ukuran berkas tidak sesuai catatan.';
            }
        } catch (\Throwable) {
            return 'penyimpanan berkas tidak dapat diakses.';
        }

        if (! in_array($attachment['mime_type'], ['image/jpeg', 'image/png', 'application/pdf', 'image/heic', 'image/heif'], true)) {
            return 'format berkas tidak dikenali; berkas asli tetap disertakan dalam ZIP.';
        }

        return null;
    }
}
