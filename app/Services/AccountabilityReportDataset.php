<?php

namespace App\Services;

use App\Models\OperationalAdvance;
use App\Models\ReimbursementClaim;
use App\Models\Transaction;
use App\Models\TransactionRevision;
use App\Models\User;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;

class AccountabilityReportDataset
{
    public function __construct(
        private FinancialReportService $reports,
        private FinancialReportAttachmentExporter $attachments,
        private AdvanceSettlementWorkflow $settlementWorkflow,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array{rows: list<list<mixed>>, attachments: list<array<string, mixed>>, groups: list<array<string, mixed>>, summary: array<string, mixed>}
     */
    public function build(User $user, array $filters): array
    {
        $rows = $this->reports->exportRows($user, $filters, true);
        $attachmentData = $this->attachments->collect($user, $rows, [
            'date_from' => $filters['date_from'],
            'date_to' => $filters['date_to'],
        ]);
        $groups = [];
        $cashMetadata = [];
        $totalFromReport = '0.00';

        foreach ($attachmentData['rows'] as $index => $row) {
            if ($index === 0) {
                continue;
            }

            $section = (string) ($row[0] ?? '');
            if ($section === 'Ringkasan') {
                if (($row[4] ?? '') === 'Realisasi beban') {
                    $totalFromReport = $this->decimal($row[10] ?? '0');
                }

                continue;
            }
            $number = trim((string) ($row[3] ?? ''));
            $sourceType = (string) ($row[2] ?? '');
            if ($section === 'Arus kas' && $sourceType === 'expense' && $number !== '') {
                $cashMetadata[$number] = [
                    'date' => $row[1] ?? null,
                    'description' => (string) ($row[4] ?? ''),
                    'responsible' => (string) ($row[5] ?? ''),
                    'account' => (string) ($row[6] ?? ''),
                ];

                continue;
            }
            $key = match (true) {
                $section === 'Kewajiban bon' => 'advance:'.$number,
                $section === 'Realisasi beban' && $sourceType === 'expense' => 'transaction:'.$number,
                $section === 'Realisasi beban' && $sourceType === 'reimbursement' => 'reimbursement:'.$number,
                $section === 'Realisasi beban' && in_array($sourceType, ['advance_settlement', 'advance_adjustment'], true) => 'advance:'.$number,
                default => null,
            };
            if ($key === null || $number === '') {
                continue;
            }

            if (! isset($groups[$key])) {
                $groups[$key] = $this->newGroup($key, $section, $sourceType, $number, $row);
            }

            if ($section === 'Kewajiban bon') {
                $groups[$key]['status'] = $this->status((string) ($row[2] ?? ''));
                $groups[$key]['due_date'] = $this->date($row[13] ?? null);
                $groups[$key]['position_expense'] = $this->decimal($row[10] ?? '0');
                $groups[$key]['return_outstanding'] = $this->decimal($row[11] ?? '0');
                $groups[$key]['reimbursement_outstanding'] = $this->decimal($row[12] ?? '0');
            }

            $group = &$groups[$key];
            $group['dates'][] = $row[1] ?? null;
            $group['evidence_references'] = array_values(array_unique([
                ...$group['evidence_references'],
                ...array_filter(explode(', ', (string) ($row[15] ?? ''))),
            ]));
            if ($section === 'Realisasi beban') {
                $amount = $this->decimal($row[10] ?? '0');
                $sourceItemId = is_numeric($row[16] ?? null) ? (int) $row[16] : null;
                $ownerType = match ($sourceType) {
                    'advance_settlement', 'advance_adjustment' => 'advance_settlement_item',
                    'reimbursement' => 'reimbursement_claim_item',
                    default => null,
                };
                $itemKey = $ownerType !== null && $sourceItemId !== null ? $ownerType.':'.$sourceItemId : 'row:'.$index;
                $existingItemIndex = array_search($itemKey, $group['_item_keys'] ?? [], true);
                if ($existingItemIndex !== false) {
                    $group['items'][$existingItemIndex]['amount'] = $this->add($group['items'][$existingItemIndex]['amount'], $amount);
                    $group['items'][$existingItemIndex]['evidence_references'] = array_values(array_unique([
                        ...$group['items'][$existingItemIndex]['evidence_references'],
                        ...array_filter(explode(', ', (string) ($row[15] ?? ''))),
                    ]));
                    if ($sourceType === 'advance_adjustment') {
                        $group['items'][$existingItemIndex]['status'] = 'Diterima · dikoreksi';
                        $group['items'][$existingItemIndex]['corrections'][] = [
                            'description' => (string) ($row[4] ?? ''),
                            'amount' => $amount,
                        ];
                    }
                } else {
                    $group['_item_keys'][] = $itemKey;
                    $group['items'][] = [
                        'date' => $this->date($row[1] ?? null),
                        'description' => (string) ($row[4] ?? ''),
                        'classification' => (string) ($row[6] ?? ''),
                        'activity' => (string) ($row[7] ?? ''),
                        'amount' => $amount,
                        'source_item_id' => $sourceItemId,
                        'owner_type' => $ownerType,
                        'corrections' => $sourceType === 'advance_adjustment' ? [['description' => (string) ($row[4] ?? ''), 'amount' => $amount]] : [],
                        'source_type' => $sourceType,
                        'status' => $sourceType === 'advance_adjustment' ? 'Koreksi disetujui' : 'Diterima',
                        'evidence_references' => array_values(array_filter(explode(', ', (string) ($row[15] ?? '')))),
                    ];
                }
                $group['period_realized'] = $this->add($group['period_realized'], $amount);
            }
            unset($group);

        }

        foreach ($cashMetadata as $number => $metadata) {
            $key = 'transaction:'.$number;
            if (! isset($groups[$key])) {
                continue;
            }
            $groups[$key]['description'] = $metadata['description'];
            $groups[$key]['responsible'] = $metadata['responsible'];
            $groups[$key]['account'] = $metadata['account'];
            $groups[$key]['date_sort'] = $this->dateSort($metadata['date']);
            $groups[$key]['dates'][] = $metadata['date'];
        }

        $this->addCorrectionContext($groups);
        $this->addAdvancePositions($groups);
        $this->addReimbursementStatus($groups);

        $attachments = array_map(function (array $attachment): array {
            $attachment['context_label'] = $this->attachmentContext($attachment);

            return $attachment;
        }, $attachmentData['attachments']);

        foreach ($attachments as $attachment) {
            $reference = (string) ($attachment['reference'] ?? '');
            foreach ([
                'advance_number' => 'advance:',
                'reimbursement_number' => 'reimbursement:',
            ] as $contextKey => $groupPrefix) {
                $businessNumber = trim((string) ($attachment[$contextKey] ?? ''));
                $businessKey = $groupPrefix.$businessNumber;
                if ($reference !== '' && $businessNumber !== '' && isset($groups[$businessKey])) {
                    $groups[$businessKey]['evidence_references'] = array_values(array_unique([
                        ...$groups[$businessKey]['evidence_references'],
                        $reference,
                    ]));
                }
            }
        }

        $attachmentsByReference = collect($attachments)->keyBy('reference');
        $evidenceByOwner = collect($attachments)
            ->filter(fn (array $attachment): bool => in_array($attachment['owner_type'] ?? '', ['advance_settlement_item', 'reimbursement_claim_item'], true))
            ->groupBy(fn (array $attachment): string => $attachment['owner_type'].':'.$attachment['owner_id']);
        foreach ($groups as &$group) {
            unset($group['_item_keys']);
            $group['evidence'] = collect($group['evidence_references'])
                ->map(fn (string $reference): ?array => $attachmentsByReference->get($reference))
                ->filter()->values()->all();
            $group['date'] = $this->firstDate($group['dates']);
            $group['total'] = $group['kind'] === 'expense'
                ? $group['period_realized']
                : $group['period_realized'];
            foreach ($group['items'] as &$item) {
                $ownerType = $item['owner_type'];
                $owned = $ownerType !== null && $item['source_item_id'] !== null
                    ? $evidenceByOwner->get($ownerType.':'.$item['source_item_id'], collect())
                    : collect();
                $item['evidence'] = $owned->values()->all();
                $item['evidence_required'] = $ownerType !== null;
                $item['evidence_complete'] = ! $item['evidence_required']
                    || ($owned->isNotEmpty() && $owned->every(fn (array $evidence): bool => (bool) ($evidence['available'] ?? false)));
                $item['type_label'] = $ownerType === 'reimbursement_claim_item'
                    ? 'Rincian penggantian biaya'
                    : ($item['corrections'] !== [] ? 'Item settlement · koreksi' : 'Item settlement');
            }
            unset($item);
            $group['context_evidence'] = collect($group['evidence'])
                ->reject(fn (array $attachment): bool => in_array($attachment['owner_type'] ?? '', ['advance_settlement_item', 'reimbursement_claim_item'], true))
                ->values()->all();
            $group['metadata'] = $this->metadata($group);
        }
        unset($group);

        $groups = array_values($groups);
        usort($groups, fn (array $left, array $right): int => [$left['date_sort'], $left['number']] <=> [$right['date_sort'], $right['number']]);
        foreach ($groups as $index => &$group) {
            $group['sequence'] = $index + 1;
        }
        unset($group);

        return [
            'rows' => $attachmentData['rows'],
            'attachments' => $attachments,
            'groups' => $groups,
            'summary' => [
                'organization' => (string) config('app.name', 'SpendCheck'),
                'section' => $user->department?->name,
                'period_from' => $filters['date_from'],
                'period_to' => $filters['date_to'],
                'filters' => $this->activeFilters($user, $filters, $attachmentData['rows']),
                'realized_total' => $totalFromReport,
                'group_count' => count($groups),
                'document_count' => count($attachmentData['attachments']),
                'loaded_document_count' => collect($attachmentData['attachments'])->filter(fn (array $item): bool => ($item['available'] ?? false) === true)->count(),
                'failed_count' => collect($attachmentData['attachments'])->filter(fn (array $item): bool => ! ($item['available'] ?? false))->count(),
                'required_evidence_item_count' => collect($groups)->flatMap(fn (array $group): array => $group['items'])->filter(fn (array $item): bool => $item['evidence_required'])->count(),
                'incomplete_evidence_item_count' => collect($groups)->flatMap(fn (array $group): array => $group['items'])->filter(fn (array $item): bool => $item['evidence_required'] && ! $item['evidence_complete'])->count(),
                'group_realized_total' => $this->groupTotal($groups),
                'financial_reconciliation_consistent' => BigDecimal::of($this->groupTotal($groups))->isEqualTo($totalFromReport),
                'exported_at' => now(),
                'exported_by' => $user->name,
                'warnings' => $attachmentData['warnings'],
                'attachment_reconciliation' => $attachmentData['reconciliation'],
            ],
        ];
    }

    /** @param list<mixed> $row
     * @return array<string, mixed>
     */
    private function newGroup(string $key, string $section, string $sourceType, string $number, array $row): array
    {
        $kind = match (true) {
            str_starts_with($key, 'transaction:') => 'expense',
            str_starts_with($key, 'reimbursement:') => 'reimbursement',
            default => 'advance',
        };

        return [
            'key' => $key,
            'kind' => $kind,
            'number' => $number,
            'title' => match ($kind) {
                'expense' => 'Pengeluaran langsung',
                'advance' => 'Pertanggungjawaban bon',
                default => 'Penggantian biaya mandiri',
            },
            'date_sort' => $this->dateSort($row[1] ?? null),
            'dates' => [],
            'description' => (string) ($row[4] ?? ''),
            'responsible' => (string) ($row[5] ?? ''),
            'account' => $kind === 'advance' ? '' : (string) ($row[6] ?? ''),
            'status' => $kind === 'expense' ? 'Diposting' : $this->status((string) ($row[2] ?? '')),
            'due_date' => $section === 'Kewajiban bon' ? $this->date($row[13] ?? null) : null,
            'items' => [],
            'evidence_references' => [],
            'period_realized' => '0.00',
            'disbursed' => null,
            'disbursed_at' => null,
            'approved_amount' => null,
            'position_expense' => null,
            'return_outstanding' => null,
            'reimbursement_outstanding' => null,
            'payment_status' => null,
            'correction' => null,
            'source_type' => $sourceType,
            'position_expense' => $section === 'Kewajiban bon' ? $this->decimal($row[10] ?? '0') : null,
            'return_outstanding' => $section === 'Kewajiban bon' ? $this->decimal($row[11] ?? '0') : null,
            'reimbursement_outstanding' => $section === 'Kewajiban bon' ? $this->decimal($row[12] ?? '0') : null,
        ];
    }

    /** @param array<string, mixed> $group
     * @return list<array{0: string, 1: string}>
     */
    private function metadata(array $group): array
    {
        $metadata = [
            [$group['kind'] === 'advance' ? 'Tanggal pengajuan' : 'Tanggal', $group['date'] ?? '-'],
            ['Uraian', $group['description'] ?: '-'],
            ['Kategori / subkategori', $this->uniqueItems($group['items'], 'classification')],
            ['Kegiatan', $this->uniqueItems($group['items'], 'activity')],
            ['Penanggung jawab', $group['responsible'] ?: '-'],
            ['Status', $group['status']],
        ];

        foreach ($group['items'] as $index => $item) {
            $details = array_filter([
                (string) ($item['description'] ?? ''),
                $this->money((string) ($item['amount'] ?? '0')),
            ]);
            $metadata[] = ['Item '.($index + 1), implode(' · ', $details)];
        }

        if ($group['kind'] === 'expense') {
            $metadata[] = ['Akun kas', $group['account'] ?: '-'];
            $metadata[] = ['Nominal total', $this->money($group['total'] ?? '0')];
        } elseif ($group['kind'] === 'advance') {
            $metadata[] = ['Jatuh tempo', $group['due_date'] ?: '-'];
            $metadata[] = ['Dana disetujui', $group['approved_amount'] === null ? '-' : $this->money($group['approved_amount'])];
            $metadata[] = ['Tanggal pencairan', $group['disbursed_at'] ?: 'Belum dicairkan'];
            $metadata[] = ['Dana dicairkan', $group['disbursed'] === null ? 'Belum dicairkan' : $this->money($group['disbursed'])];
            $metadata[] = ['Realisasi diterima dalam periode', $this->money($group['period_realized'] ?? '0')];
            $metadata[] = ['Beban bon diakui', $this->money($group['position_expense'] ?? '0')];
            $metadata[] = ['Sisa yang harus dikembalikan', $this->money($group['return_outstanding'] ?? '0')];
            $metadata[] = ['Kekurangan yang harus dibayar', $this->money($group['reimbursement_outstanding'] ?? '0')];
        } else {
            $metadata[] = ['Nominal disetujui dalam periode', $this->money($group['period_realized'] ?? '0')];
            $metadata[] = ['Pembayaran', $group['payment_status'] ?? 'Status mengikuti transaksi pembayaran tercatat'];
        }

        if (filled($group['correction'] ?? null)) {
            $metadata[] = ['Koreksi', (string) $group['correction']];
        }

        return array_values(array_filter($metadata, fn (array $item): bool => $item[1] !== ''));
    }

    /** @param array<string, mixed> $groups */
    private function addCorrectionContext(array &$groups): void
    {
        $numbers = collect(array_values($groups))->filter(fn (array $group): bool => $group['kind'] === 'expense')->pluck('number')->all();
        if ($numbers === []) {
            return;
        }

        $transactions = Transaction::query()->whereIn('number', $numbers)->get(['id', 'number', 'reversal_of_id']);
        $numbersById = $transactions->mapWithKeys(fn (Transaction $transaction): array => [$transaction->id => $transaction->number]);
        $selectedIds = $transactions->modelKeys();
        $revisions = TransactionRevision::query()
            ->whereIn('transaction_id', $selectedIds)
            ->orWhereIn('replacement_transaction_id', $selectedIds)
            ->get(['transaction_id', 'replacement_transaction_id']);

        foreach ($transactions as $transaction) {
            $parts = [];
            if ($transaction->reversal_of_id !== null) {
                $parts[] = isset($numbersById[$transaction->reversal_of_id])
                    ? 'Reversal dari '.$numbersById[$transaction->reversal_of_id]
                    : 'Reversal terhubung ke transaksi di luar hasil periode/filter';
            }
            foreach ($revisions->where('transaction_id', $transaction->id) as $revision) {
                $parts[] = isset($numbersById[$revision->replacement_transaction_id])
                    ? 'Diganti oleh '.$numbersById[$revision->replacement_transaction_id]
                    : 'Ada replacement di luar hasil periode/filter';
            }
            foreach ($revisions->where('replacement_transaction_id', $transaction->id) as $revision) {
                $parts[] = isset($numbersById[$revision->transaction_id])
                    ? 'Replacement untuk '.$numbersById[$revision->transaction_id]
                    : 'Menggantikan transaksi di luar hasil periode/filter';
            }
            if ($parts !== []) {
                $groups['transaction:'.$transaction->number]['correction'] = implode('; ', array_unique($parts));
            }
        }
    }

    /** @param array<string, mixed> $groups */
    private function addAdvancePositions(array &$groups): void
    {
        $numbers = collect(array_values($groups))->filter(fn (array $group): bool => $group['kind'] === 'advance')->pluck('number')->all();
        if ($numbers === []) {
            return;
        }

        $advances = OperationalAdvance::query()->whereIn('number', $numbers)
            ->get(['id', 'number', 'status', 'approved_amount', 'disbursed_amount', 'disbursed_at']);
        $advanceSummaries = $this->settlementWorkflow->summaries($advances);

        $advances->each(function (OperationalAdvance $advance) use (&$groups, $advanceSummaries): void {
            $group = &$groups['advance:'.$advance->number];
            if (! $group) {
                return;
            }
            $summary = $advanceSummaries[$advance->id];
            $group['status'] = $this->status((string) $advance->status);
            $group['approved_amount'] = $advance->approved_amount === null ? null : (string) $advance->approved_amount;
            $group['disbursed'] = $advance->disbursed_at === null ? null : (string) ($advance->disbursed_amount ?? '0.00');
            $group['disbursed_at'] = $advance->disbursed_at === null ? null : $this->date($advance->disbursed_at);
            $group['position_expense'] = (string) $summary['accepted_expense'];
            $group['return_outstanding'] = (string) $summary['return_outstanding'];
            $group['reimbursement_outstanding'] = (string) $summary['reimbursement_outstanding'];
            unset($group);
        });

    }

    /** @param array<string, mixed> $groups */
    private function addReimbursementStatus(array &$groups): void
    {
        $numbers = collect(array_values($groups))->filter(fn (array $group): bool => $group['kind'] === 'reimbursement')->pluck('number')->all();
        if ($numbers === []) {
            return;
        }

        ReimbursementClaim::query()->withExists('payments')->whereIn('number', $numbers)
            ->get(['number', 'status'])
            ->each(function (ReimbursementClaim $claim) use (&$groups): void {
                $group = &$groups['reimbursement:'.$claim->number];
                if (! $group) {
                    return;
                }
                $group['status'] = $this->status((string) $claim->status);
                $group['payment_status'] = $claim->payments_exists ? 'Pembayaran tercatat' : 'Belum ada pembayaran tercatat';
                unset($group);
            });
    }

    /** @param array<string, mixed> $user
     * @param  array<string, mixed>  $filters
     * @return list<string>
     */
    private function activeFilters(User $user, array $filters, array $rows): array
    {
        $labels = [];
        foreach ([
            'person_user_id' => ['people.view', 'Pemegang/pelaksana'],
            'category_id' => ['categories.view', 'Kategori'],
            'subcategory_id' => ['subcategories.view', 'Subkategori'],
            'activity_id' => ['activities.view', 'Kegiatan'],
            'cash_account_id' => ['cash_accounts.view', 'Akun kas'],
            'advance_status' => ['operational_advances.view', 'Status bon'],
            'type' => [null, 'Jenis transaksi'],
        ] as $key => [$permission, $label]) {
            if (! filled($filters[$key] ?? null)) {
                continue;
            }
            if ($permission !== null && ! $user->can($permission)) {
                $labels[] = $label.' (aktif)';

                continue;
            }
            $values = collect(array_slice($rows, 1))->filter(function (array $row) use ($key): bool {
                return match ($key) {
                    'person_user_id' => in_array($row[0] ?? '', ['Arus kas', 'Realisasi beban', 'Kewajiban bon'], true),
                    'category_id', 'subcategory_id' => ($row[0] ?? '') === 'Realisasi beban',
                    'activity_id' => in_array($row[0] ?? '', ['Arus kas', 'Realisasi beban', 'Kewajiban bon'], true),
                    'cash_account_id' => ($row[0] ?? '') === 'Arus kas',
                    'advance_status' => ($row[0] ?? '') === 'Kewajiban bon',
                    default => false,
                };
            })->map(fn (array $row): string => match ($key) {
                'person_user_id' => (string) ($row[5] ?? ''),
                'category_id', 'subcategory_id' => (string) ($row[6] ?? ''),
                'activity_id' => (string) ($row[7] ?? ''),
                'cash_account_id' => (string) ($row[6] ?? ''),
                'advance_status' => $this->status((string) ($row[2] ?? '')),
                default => '',
            })->filter()->unique()->values();
            $value = match ($key) {
                'type' => $this->status((string) $filters[$key]),
                default => $values->implode(', '),
            };
            $labels[] = $label.': '.($value !== '' ? $value : 'aktif');
        }

        return $labels;
    }

    /** @param list<array<string, mixed>> $items */
    private function uniqueItems(array $items, string $key): string
    {
        return implode(', ', array_values(array_unique(array_filter(array_column($items, $key), fn (mixed $value): bool => is_string($value) && $value !== '')))) ?: '-';
    }

    /** @param list<mixed> $dates */
    private function firstDate(array $dates): string
    {
        $date = collect($dates)->filter()->sortBy(fn (mixed $value): string => $this->dateSort($value))->first();

        return $this->date($date);
    }

    private function dateSort(mixed $value): string
    {
        try {
            return CarbonImmutable::parse($value)->format('Y-m-d H:i:s');
        } catch (\Throwable) {
            return '9999-12-31 23:59:59';
        }
    }

    private function date(mixed $value): string
    {
        try {
            return CarbonImmutable::parse($value)->format('d/m/Y');
        } catch (\Throwable) {
            return '-';
        }
    }

    private function status(string $status): string
    {
        return match ($status) {
            'income' => 'Pemasukan', 'expense' => 'Pengeluaran', 'transfer' => 'Transfer',
            'advance_payout' => 'Pencairan bon', 'advance_return' => 'Pengembalian sisa', 'advance_repay' => 'Pembayaran kekurangan',
            'reimburse_pay' => 'Pembayaran penggantian biaya', 'reversal' => 'Pembalikan transaksi', 'opening_balance' => 'Saldo awal',
            'draft' => 'Draft', 'submitted' => 'Diajukan', 'revision_requested' => 'Perlu revisi', 'approved' => 'Disetujui',
            'disbursed' => 'Dicairkan', 'settlement_in_review' => 'Pemeriksaan', 'partially_accounted' => 'Sebagian dipertanggungjawabkan',
            'return_due' => 'Menunggu pengembalian', 'reimbursement_due' => 'Menunggu pembayaran', 'settled' => 'Selesai',
            'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan', 'posted' => 'Diposting',
            'advance_settlement' => 'Pertanggungjawaban bon', 'advance_adjustment' => 'Koreksi pertanggungjawaban',
            'reimbursement' => 'Penggantian biaya mandiri', default => $status,
        };
    }

    /** @param array<string, mixed> $attachment */
    private function attachmentContext(array $attachment): string
    {
        $identity = explode(':', (string) ($attachment['identity'] ?? ''));
        $ownerType = $identity[2] ?? '';
        $transactionType = (string) ($attachment['transaction_type'] ?? '');

        if ($ownerType === 'advance_settlement_item') {
            return 'Item settlement';
        }
        if ($ownerType === 'reimbursement_claim_item') {
            return 'Rincian penggantian biaya';
        }
        if ($ownerType === 'operational_advance') {
            return 'Pengajuan bon';
        }

        return match ($transactionType) {
            'advance_payout' => 'Pencairan bon',
            'advance_return' => 'Pengembalian sisa bon',
            'advance_repay' => 'Pembayaran kekurangan bon',
            'reimburse_pay' => 'Pembayaran penggantian biaya',
            'reversal', 'advance_adjustment' => 'Koreksi transaksi',
            default => 'Bukti transaksi',
        };
    }

    private function decimal(mixed $value): string
    {
        if ($value instanceof SpreadsheetNumber) {
            $value = $value->value;
        }

        $amount = trim((string) $value);

        return $amount === '' ? '0.00' : (string) BigDecimal::of($amount)->toScale(2);
    }

    private function add(string $left, string $right): string
    {
        return (string) BigDecimal::of($left)->plus($right)->toScale(2);
    }

    /** @param list<array<string, mixed>> $groups */
    private function groupTotal(array $groups): string
    {
        $total = '0.00';
        foreach ($groups as $group) {
            $total = $this->add($total, (string) ($group['period_realized'] ?? '0.00'));
        }

        return $total;
    }

    private function money(string $amount): string
    {
        return "Rp\u{00A0}".number_format((float) $amount, 0, ',', '.');
    }
}
