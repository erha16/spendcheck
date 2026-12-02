<section id="pertanggungjawaban" class="space-y-5 rounded-xl border border-slate-200 bg-white p-5">
    @php
        $settlementStatusLabels = ['draft' => 'Belum diajukan', 'submitted' => 'Diajukan', 'in_review' => 'Sedang diperiksa', 'revision_requested' => 'Perlu perbaikan', 'completed' => 'Selesai diperiksa'];
        $itemStatusLabels = ['pending' => 'Menunggu pemeriksaan', 'accepted' => 'Disetujui', 'revision_requested' => 'Perlu perbaikan', 'rejected' => 'Ditolak', 'superseded' => 'Diganti'];
        $decimalDisplay = fn (string $value): string => number_format((float) $value, 2, ',', '.');
        $isDriver = auth()->user()->hasRole('driver');
    @endphp
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div><h2 class="text-xl font-semibold">Laporan belanja bon</h2><p class="mt-1 text-sm text-slate-600">Belanja dan bukti yang sudah diperiksa akan mengurangi sisa uang bon.</p></div>
        @if($canSubmitSettlement)
            <a href="{{ route('operational-advances.settlements.create', $advance) }}" class="inline-flex min-h-11 items-center rounded-xl bg-brand-primary px-4 text-sm font-semibold text-white">Buat laporan belanja</a>
        @endif
    </div>

    @if($isDriver)
        <dl class="grid grid-cols-1 gap-3 sm:grid-cols-3">
            <div class="rounded-lg bg-slate-50 p-3"><dt class="text-xs text-slate-500">Uang bon</dt><dd class="mt-1 font-semibold">Rp {{ $decimalDisplay($settlementSummary['disbursed']) }}</dd></div>
            <div class="rounded-lg bg-success-soft p-3"><dt class="text-xs text-success-text">Belanja disetujui</dt><dd class="mt-1 font-semibold">Rp {{ $decimalDisplay($settlementSummary['accepted_expense']) }}</dd></div>
            <div class="rounded-lg bg-warning-soft p-3"><dt class="text-xs text-warning-text">Sisa uang bon</dt><dd class="mt-1 font-semibold">Rp {{ $decimalDisplay($settlementSummary['return_outstanding']) }}</dd></div>
            @if((float) $settlementSummary['reimbursement_outstanding'] > 0)<div class="rounded-lg bg-info-soft p-3"><dt class="text-xs text-info-strong">Penggantian belum dibayar</dt><dd class="mt-1 font-semibold">Rp {{ $decimalDisplay($settlementSummary['reimbursement_outstanding']) }}</dd></div>@endif
        </dl>
        <p class="text-xs text-slate-500">Laporkan semua belanja terlebih dahulu. Setelah itu, kembalikan sisa uang bon jika masih ada.</p>
    @else
        <dl class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-lg bg-slate-50 p-3"><dt class="text-xs text-slate-500">Uang diterima</dt><dd class="mt-1 font-semibold">Rp {{ $decimalDisplay($settlementSummary['disbursed']) }}</dd></div>
            <div class="rounded-lg bg-success-soft p-3"><dt class="text-xs text-success-text">Belanja disetujui</dt><dd class="mt-1 font-semibold">Rp {{ $decimalDisplay($settlementSummary['accepted_expense']) }}</dd></div>
            <div class="rounded-lg bg-info-soft p-3"><dt class="text-xs text-info-strong">Sisa uang dikembalikan</dt><dd class="mt-1 font-semibold">Rp {{ $decimalDisplay($settlementSummary['returned']) }}</dd></div>
            <div class="rounded-lg bg-warning-soft p-3"><dt class="text-xs text-warning-text">Sisa yang perlu dikembalikan</dt><dd class="mt-1 font-semibold">Rp {{ $decimalDisplay($settlementSummary['return_outstanding']) }}</dd></div>
            <div class="rounded-lg bg-success-soft p-3"><dt class="text-xs text-success-text">Penggantian sudah dibayar</dt><dd class="mt-1 font-semibold">Rp {{ $decimalDisplay($settlementSummary['reimbursed']) }}</dd></div>
            <div class="rounded-lg bg-danger-soft p-3"><dt class="text-xs text-danger-text">Penggantian belum dibayar</dt><dd class="mt-1 font-semibold">Rp {{ $decimalDisplay($settlementSummary['reimbursement_outstanding']) }}</dd></div>
        </dl>
        <p class="text-xs text-slate-500">Ringkasan ini menunjukkan uang yang diterima, belanja yang disetujui, serta sisa atau kekurangan yang masih perlu diselesaikan.</p>
    @endif

    @forelse($advance->settlements->sortBy('batch_number') as $settlement)
        <article id="pertanggungjawaban-{{ $settlement->batch_number }}" class="space-y-4 rounded-xl border border-slate-200 p-4">
            <header class="flex flex-wrap items-start justify-between gap-3">
                <div><h3 class="font-semibold">Pengajuan {{ $settlement->batch_number }}</h3><p class="mt-1 text-xs text-slate-500">Diajukan {{ $settlement->submitter?->name }} · {{ $settlement->submitted_at?->format('d M Y H:i') }}</p></div>
                <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700">{{ $settlementStatusLabels[$settlement->status] ?? $settlement->status }}</span>
            </header>

            @foreach($settlement->items->sortBy('id') as $item)
                <section class="space-y-3 rounded-lg border border-slate-200 p-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <div class="flex flex-wrap items-center gap-2"><h4 class="font-semibold">{{ $item->description }}</h4><span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs">{{ $itemStatusLabels[$item->review_status] ?? $item->review_status }}</span></div>
                            <p class="mt-1 text-sm text-slate-600">{{ $item->occurred_at->format('d M Y H:i') }} · {{ $item->category?->name }}{{ $item->subcategory ? ' / '.$item->subcategory->name : '' }}{{ $item->activity ? ' · '.$item->activity->name : '' }}</p>
                            <p class="mt-1 text-sm font-semibold">Rp {{ $decimalDisplay($item->amount) }}</p>
                            <p class="mt-1 text-xs text-slate-500">Versi diajukan {{ $item->submitter?->name }}@if($item->reviewer) · diperiksa {{ $item->reviewer->name }} @endif</p>
                            @if($item->replacesItem)<p class="mt-1 text-xs text-slate-500">Menggantikan “{{ $item->replacesItem->description }}” · Rp {{ number_format((float) $item->replacesItem->amount, 2, ',', '.') }}</p>@endif
                            @if($item->replacement->isNotEmpty())<p class="mt-1 text-xs text-slate-500">Memiliki versi penerus; versi ini tidak dihitung sebagai beban.</p>@endif
                            @if($item->review_reason)<p class="mt-2 whitespace-pre-line rounded bg-warning-soft p-2 text-sm text-warning-strong">Catatan pemeriksa: {{ $item->review_reason }}</p>@endif
                        </div>
                    </div>

                    <ul class="space-y-2 border-t border-slate-100 pt-3">
                        @foreach($item->attachments as $attachment)
                            <li class="flex flex-wrap items-center justify-between gap-2 text-sm">
                                <span>{{ $attachment->original_name }} · {{ number_format($attachment->size_bytes / 1024, 0) }} KB</span>
                                <span class="flex gap-3"><a class="inline-flex min-h-11 items-center text-success-text underline" href="{{ route('operational-advances.settlement-attachments', ['operationalAdvance' => $advance, 'advanceSettlement' => $settlement, 'item' => $item, 'attachment' => $attachment, 'mode' => 'preview']) }}" target="_blank" rel="noopener">Lihat</a><a class="inline-flex min-h-11 items-center text-success-text underline" href="{{ route('operational-advances.settlement-attachments', ['operationalAdvance' => $advance, 'advanceSettlement' => $settlement, 'item' => $item, 'attachment' => $attachment, 'mode' => 'download']) }}">Unduh</a></span>
                            </li>
                        @endforeach
                    </ul>

                    @if($canReviewSettlements && $item->review_status === 'pending' && (int) $item->submitted_by !== (int) auth()->id())
                        <form method="POST" action="{{ route('operational-advances.settlement-items.review', ['operationalAdvance' => $advance, 'advanceSettlement' => $settlement, 'item' => $item]) }}" class="grid grid-cols-1 gap-2 border-t border-slate-100 pt-3 sm:grid-cols-[1fr_2fr_auto]">
                            @csrf
                            <select name="decision" required class="border border-slate-300 text-sm min-h-11 rounded-xl bg-white px-3 py-2.5 focus:border-brand-500 focus:ring-1 focus:ring-brand-500"><option value="accepted">Terima</option><option value="revision_requested">Minta revisi</option><option value="rejected">Tolak</option></select>
                            <input name="reason" placeholder="Alasan wajib untuk revisi atau penolakan" class="border border-slate-300 text-sm min-h-11 rounded-xl bg-white px-3 py-2.5 focus:border-brand-500 focus:ring-1 focus:ring-brand-500">
                            <button class="min-h-11 rounded-lg bg-brand-primary px-3 py-2 text-sm font-semibold text-white">Simpan keputusan</button>
                        </form>
                    @endif

                    @if($canSubmitSettlementRevision && $item->review_status === 'revision_requested' && $item->replacement->isEmpty())
                        <a href="{{ route('operational-advances.settlement-items.revisions.create', ['operationalAdvance' => $advance, 'item' => $item]) }}" class="inline-flex min-h-11 items-center rounded-xl border border-warning-border px-3 text-sm font-semibold text-warning-strong">Perbaiki dan ajukan ulang</a>
                    @endif

                    @if($canRequestSettlementAdjustment && $item->review_status === 'accepted')
                        @php $pendingAdjustment = $item->adjustments->firstWhere('status', 'pending'); @endphp
                        @if($pendingAdjustment)
                            <p class="rounded bg-warning-soft p-2 text-sm text-warning-strong">Koreksi item ini sedang menunggu pemeriksaan.</p>
                        @else
                            <details class="border-t border-slate-100 pt-3">
                                <summary class="cursor-pointer text-sm font-semibold text-warning-text">Perbaiki belanja yang disetujui</summary>
                                <div class="mt-3 grid grid-cols-1 gap-4 lg:grid-cols-2">
                                    <form method="POST" action="{{ route('operational-advances.settlement-items.adjustments.store', ['operationalAdvance' => $advance, 'item' => $item]) }}" class="space-y-2 rounded-lg bg-slate-50 p-3">
                                        @csrf
                                        <input type="hidden" name="adjustment_group_id" value="{{ (string) \Illuminate\Support\Str::uuid7() }}">
                                        <input type="hidden" name="mode" value="replace">
                                        <h5 class="font-medium">Ubah jumlah atau kategori</h5>
                                        <x-transaction-date-time-picker id="settlement-adjustment-date-{{ $item->id }}" :value="now()->format('Y-m-d\\TH:i')" label="Tanggal koreksi" :max="now()->format('Y-m-d\\TH:i')" />
                                        <label class="block text-xs font-medium">Alasan<textarea name="reason" required minlength="5" rows="2" class="mt-1 w-full rounded border border-slate-300 text-sm min-h-20 rounded-xl bg-white px-3 py-2.5 focus:border-brand-500 focus:ring-1 focus:ring-brand-500"></textarea></label>
                                        <label class="block text-xs font-medium">Deskripsi pengganti<input name="description" value="{{ $item->description }}" required class="mt-1 min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"></label>
                                        <label class="block text-xs font-medium">Nominal pengganti<input name="amount" type="text" inputmode="decimal" data-money-input required class="mt-1 w-full rounded border border-slate-300 text-sm min-h-11 rounded-xl bg-white px-3 py-2.5 focus:border-brand-500 focus:ring-1 focus:ring-brand-500"></label>
                                        <label class="block text-xs font-medium">Kategori<select name="category_id" data-adjustment-category required class="mt-1 w-full rounded border border-slate-300 text-sm min-h-11 rounded-xl bg-white px-3 py-2.5 focus:border-brand-500 focus:ring-1 focus:ring-brand-500"><option value="">Pilih kategori</option>@foreach($settlementCategories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select></label>
                                        <label class="block text-xs font-medium">Subkategori<select name="subcategory_id" data-adjustment-subcategory class="mt-1 w-full rounded border border-slate-300 text-sm min-h-11 rounded-xl bg-white px-3 py-2.5 focus:border-brand-500 focus:ring-1 focus:ring-brand-500"><option value="">Pilih jika tersedia</option>@foreach($settlementCategories as $category)@foreach($category->subcategories as $subcategory)<option value="{{ $subcategory->id }}" data-category-id="{{ $category->id }}">{{ $subcategory->name }}</option>@endforeach @endforeach</select></label>
                                        <label class="block text-xs font-medium">Kegiatan<select name="activity_id" class="mt-1 w-full rounded border border-slate-300 text-sm min-h-11 rounded-xl bg-white px-3 py-2.5 focus:border-brand-500 focus:ring-1 focus:ring-brand-500"><option value="">Tanpa kegiatan khusus</option>@foreach($settlementActivities as $activity)<option value="{{ $activity->id }}">{{ $activity->name }}</option>@endforeach</select></label>
                                        <p class="text-xs text-slate-500">Perubahan akan berlaku setelah disetujui.</p>
                                        <button class="min-h-11 rounded bg-warning px-3 py-2 text-sm font-semibold text-white">Kirim perubahan</button>
                                    </form>
                                    <form method="POST" action="{{ route('operational-advances.settlement-items.adjustments.store', ['operationalAdvance' => $advance, 'item' => $item]) }}" class="space-y-2 rounded-lg bg-slate-50 p-3">
                                        @csrf
                                        <input type="hidden" name="adjustment_group_id" value="{{ (string) \Illuminate\Support\Str::uuid7() }}">
                                        <input type="hidden" name="mode" value="reverse">
                                        <h5 class="font-medium">Batalkan item belanja</h5>
                                        <x-transaction-date-time-picker id="settlement-reversal-date-{{ $item->id }}" :value="now()->format('Y-m-d\\TH:i')" label="Tanggal pembatalan" :max="now()->format('Y-m-d\\TH:i')" />
                                        <label class="block text-xs font-medium">Alasan pembatalan<textarea name="reason" required minlength="5" rows="2" class="mt-1 w-full rounded border border-slate-300 text-sm min-h-20 rounded-xl bg-white px-3 py-2.5 focus:border-brand-500 focus:ring-1 focus:ring-brand-500"></textarea></label>
                                        <button class="min-h-11 rounded border border-danger-border px-3 py-2 text-sm font-semibold text-danger-text">Ajukan pembatalan</button>
                                    </form>
                                </div>
                            </details>
                        @endif
                    @endif

                    @foreach($item->adjustments->groupBy('adjustment_group_id') as $groupId => $adjustmentGroup)
                        <div class="rounded-lg border border-warning-border-subtle bg-warning-soft p-3">
                            <p class="text-sm font-semibold">Koreksi {{ $adjustmentGroup->first()->status === 'pending' ? 'menunggu pemeriksaan' : ($adjustmentGroup->first()->status === 'approved' ? 'disetujui' : 'ditolak') }}</p>
                            <p class="mt-1 text-xs text-slate-700">{{ $adjustmentGroup->first()->reason }} · {{ $adjustmentGroup->first()->creator?->name }}</p>
                            <ul class="mt-2 space-y-1 text-sm">@foreach($adjustmentGroup as $adjustment)<li>{{ $adjustment->kind === 'reversal' ? 'Pembatalan' : 'Jumlah pengganti' }}: Rp {{ $decimalDisplay($adjustment->amount_delta) }}@if($adjustment->category) · {{ $adjustment->category->name }}@endif</li>@endforeach</ul>
                            @if($adjustmentGroup->first()->review_reason)<p class="mt-2 text-sm">Catatan pemeriksa: {{ $adjustmentGroup->first()->review_reason }}</p>@endif
                            @if($canReviewSettlements && $adjustmentGroup->first()->status === 'pending' && (int) $adjustmentGroup->first()->created_by !== (int) auth()->id())
                                <form method="POST" action="{{ route('operational-advances.settlement-items.adjustments.review', ['operationalAdvance' => $advance, 'item' => $item, 'adjustmentGroupId' => $groupId]) }}" class="mt-3 flex flex-wrap gap-2">
                                    @csrf
                                    <input name="review_reason" placeholder="Alasan jika menolak" class="min-w-48 flex-1 rounded border border-slate-300 text-sm min-h-11 rounded-xl bg-white px-3 py-2.5 focus:border-brand-500 focus:ring-1 focus:ring-brand-500">
                                    <button name="decision" value="approved" class="min-h-11 rounded bg-brand-primary px-3 py-2 text-sm font-semibold text-white">Setujui koreksi</button>
                                    <button name="decision" value="rejected" class="min-h-11 rounded border border-danger-border px-3 py-2 text-sm font-semibold text-danger-text">Tolak koreksi</button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </section>
            @endforeach

            @if($canReviewSettlements && $settlement->items->contains(fn ($item) => in_array($item->review_status, ['pending', 'revision_requested'], true)))
                <form method="POST" action="{{ route('operational-advances.settlements.reject', ['operationalAdvance' => $advance, 'advanceSettlement' => $settlement]) }}" class="flex flex-wrap gap-2 border-t border-slate-100 pt-3">
                    @csrf
                    <input name="reason" required minlength="5" placeholder="Alasan penolakan seluruh item terbuka" class="min-w-56 flex-1 border border-slate-300 text-sm min-h-11 rounded-xl bg-white px-3 py-2.5 focus:border-brand-500 focus:ring-1 focus:ring-brand-500">
                    <button class="min-h-11 rounded-lg border border-danger-border px-3 py-2 text-sm font-semibold text-danger-text">Tolak item yang belum diperiksa</button>
                </form>
            @endif
        </article>
    @empty
        <p class="rounded-lg bg-slate-50 p-4 text-sm text-slate-600">Belum ada laporan belanja.</p>
    @endforelse
</section>

<script>
    document.querySelectorAll('[data-adjustment-category]').forEach((categorySelect) => {
        categorySelect.addEventListener('change', () => {
            const subcategorySelect = categorySelect.closest('form').querySelector('[data-adjustment-subcategory]');
            subcategorySelect.value = '';
            Array.from(subcategorySelect.options).forEach((option) => {
                option.hidden = option.value !== '' && option.dataset.categoryId !== categorySelect.value;
            });
        });
    });
</script>
