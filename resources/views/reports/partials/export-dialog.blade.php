<details data-viewport-popover data-popover-mobile="sheet" data-popover-desktop="modal" data-popover-align="end">
    <summary data-popover-trigger aria-label="Buka opsi ekspor laporan" aria-haspopup="dialog" aria-controls="financial-report-export" aria-expanded="false" class="flex min-h-11 cursor-pointer list-none items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 [&::-webkit-details-marker]:hidden">Ekspor</summary>
    <button type="button" data-popover-backdrop class="app-viewport-popover-backdrop" aria-label="Tutup ekspor" tabindex="-1" hidden></button>
    <div id="financial-report-export" data-popover-panel role="dialog" aria-labelledby="financial-report-export-title" class="app-viewport-popover" hidden>
        <div class="mb-4 flex items-center justify-between border-b border-slate-200 pb-3">
            <h2 id="financial-report-export-title" class="text-base font-semibold text-slate-950">Ekspor laporan</h2>
            <button type="button" data-popover-close class="app-overlay-close" aria-label="Tutup ekspor"><x-app-icon name="close" class="size-4" /></button>
        </div>
        <form method="GET" action="{{ route('reports.financial.export', ['format' => 'pdf']) }}" data-financial-export-form data-export-action="{{ route('reports.financial.export', ['format' => 'pdf']) }}" data-date-from="{{ $filters['date_from'] }}" data-date-to="{{ $filters['date_to'] }}" class="space-y-4">
            <input type="hidden" name="format" value="pdf" data-export-format-value>
            @foreach(['date_from', 'date_to', 'person_user_id', 'category_id', 'subcategory_id', 'activity_id', 'cash_account_id', 'advance_status', 'type'] as $exportFilter)
                @if(filled($filters[$exportFilter] ?? null))<input type="hidden" name="{{ $exportFilter }}" value="{{ $filters[$exportFilter] }}">@endif
            @endforeach

            <div class="rounded-xl bg-slate-50 p-3">
                <p class="text-xs font-medium text-brand-700">Periode laporan</p>
                <p class="mt-1 flex items-center gap-2 text-sm font-semibold text-slate-900"><x-app-icon name="calendar" class="size-4 text-slate-500" />{{ $periodLabel }}</p>
                <p class="mt-1 text-xs text-slate-500">Filter aktif pada laporan ini akan diterapkan.</p>
            </div>

            <fieldset class="space-y-2" data-export-report-types>
                <legend class="mb-2 text-xs font-medium text-slate-600">Jenis laporan</legend>
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                    <label class="flex min-h-16 cursor-pointer items-center gap-2 rounded-xl border border-slate-200 p-3 text-sm text-slate-800 transition hover:border-slate-300 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand-500">
                        <input class="peer sr-only" type="radio" name="report_type" value="financial" checked data-export-report-type>
                        <x-app-icon name="receipt" class="size-5 shrink-0 text-slate-600 peer-checked:text-brand-800" />
                        <span class="min-w-0 flex-1 break-words font-semibold">Keuangan</span>
                    </label>
                    <label class="flex min-h-16 cursor-pointer items-center gap-2 rounded-xl border border-slate-200 p-3 text-sm text-slate-800 transition hover:border-slate-300 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand-500">
                        <input class="peer sr-only" type="radio" name="report_type" value="accountability" data-export-report-type>
                        <x-app-icon name="clipboard" class="size-5 shrink-0 text-slate-600 peer-checked:text-brand-800" />
                        <span class="min-w-0 flex-1 break-words font-semibold">Pertanggungjawaban</span>
                    </label>
                    <label class="flex min-h-16 cursor-pointer items-center gap-2 rounded-xl border border-slate-200 p-3 text-sm text-slate-800 transition hover:border-slate-300 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand-500">
                        <input class="peer sr-only" type="radio" name="report_type" value="archive" data-export-report-type>
                        <x-app-icon name="upload" class="size-5 shrink-0 text-slate-600 peer-checked:text-brand-800" />
                        <span class="min-w-0 flex-1 break-words font-semibold">Arsip transaksi</span>
                    </label>
                </div>
            </fieldset>

            <fieldset class="space-y-2" data-export-format-options>
                <legend class="mb-2 text-xs font-medium text-slate-600">Format isi laporan</legend>
                <div class="inline-flex rounded-full bg-slate-100 p-1">
                    <label class="cursor-pointer rounded-full px-3 py-2 text-xs font-medium text-slate-600 transition has-[:checked]:bg-white has-[:checked]:text-slate-950 has-[:checked]:shadow-sm has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand-500">
                        <input class="sr-only" type="radio" name="export_format_choice" value="pdf" checked data-export-format-option>PDF
                    </label>
                    <label class="cursor-pointer rounded-full px-3 py-2 text-xs font-medium text-slate-600 transition has-[:checked]:bg-white has-[:checked]:text-slate-950 has-[:checked]:shadow-sm has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand-500">
                        <input class="sr-only" type="radio" name="export_format_choice" value="xlsx" data-export-format-option>Excel
                    </label>
                </div>
            </fieldset>

            <fieldset class="space-y-2" data-financial-options>
                <legend class="mb-2 text-xs font-medium text-slate-600">Lampiran laporan keuangan</legend>
                <div class="space-y-2">
                    <label class="flex min-h-14 cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-3 text-sm transition has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand-500">
                        <input class="peer sr-only" type="radio" name="attachment_mode" value="none" checked data-export-attachment-mode>
                        <x-app-icon name="receipt" class="size-5 shrink-0 text-slate-600" />
                        <span class="min-w-0 flex-1"><span class="block font-semibold text-slate-900">Tanpa bukti</span><span class="block text-xs text-slate-500">Hanya laporan keuangan.</span></span>
                    </label>
                    <label class="flex min-h-14 cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-3 text-sm transition has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand-500" data-financial-merged-option>
                        <input class="peer sr-only" type="radio" name="attachment_mode" value="merged" data-export-attachment-mode>
                        <x-app-icon name="clipboard" class="size-5 shrink-0 text-slate-600" />
                        <span class="min-w-0 flex-1"><span class="block font-semibold text-slate-900">Gabungkan dalam PDF</span><span class="block text-xs text-slate-500">PDF audit berisi laporan, indeks, dan bukti.</span></span>
                    </label>
                    <label class="flex min-h-14 cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-3 text-sm transition has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand-500" data-financial-zip-option>
                        <input class="peer sr-only" type="radio" name="attachment_mode" value="zip" data-export-attachment-mode>
                        <x-app-icon name="upload" class="size-5 shrink-0 text-slate-600" />
                        <span class="min-w-0 flex-1"><span class="block font-semibold text-slate-900">Sertakan file asli</span><span class="block text-xs text-slate-500">Excel atau PDF beserta bukti asli dalam ZIP.</span></span>
                    </label>
                </div>
                <div data-pdf-audit-content hidden class="rounded-xl bg-slate-50 p-3">
                    <p class="text-xs font-semibold text-slate-800">Isi PDF audit</p>
                    <ul class="mt-2 space-y-1.5 text-xs text-slate-600">
                        <li>Ringkasan keuangan dan rincian transaksi.</li>
                        <li>Indeks bukti, halaman bukti, dan tautan internal.</li>
                    </ul>
                </div>
            </fieldset>

            <fieldset class="space-y-2" data-accountability-options disabled hidden>
                <legend class="mb-2 text-xs font-medium text-slate-600">Ukuran bukti</legend>
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                    <label class="flex min-h-14 cursor-pointer items-center gap-2 rounded-xl border border-slate-200 p-3 text-sm transition has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand-500"><input class="sr-only" type="radio" name="evidence_layout" value="adaptive" checked data-export-layout><span><span class="block font-semibold">Ringkas dan adaptif</span><span class="block text-xs text-slate-500">Metadata dan nota berdampingan.</span></span></label>
                    <label class="flex min-h-14 cursor-pointer items-center gap-2 rounded-xl border border-slate-200 p-3 text-sm transition has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand-500"><input class="sr-only" type="radio" name="evidence_layout" value="full" data-export-layout><span><span class="block font-semibold">Ukuran besar</span><span class="block text-xs text-slate-500">Satu grup per halaman awal.</span></span></label>
                </div>
                <p class="text-xs leading-5 text-slate-500">Bukti tidak dipotong atau diregangkan. Bukti yang gagal dimuat diberi placeholder dan peringatan.</p>
            </fieldset>

            <div class="space-y-2" data-archive-options hidden>
                <input type="hidden" name="attachment_mode" value="zip" data-export-archive-mode disabled>
                <p class="rounded-xl bg-slate-50 p-3 text-xs leading-5 text-slate-600">Arsip ZIP berisi laporan dalam format terpilih, file bukti asli, dan daftar lampiran.</p>
            </div>

            <div data-export-error role="alert" class="rounded-xl border border-danger-border bg-danger-surface p-3 text-sm text-danger-text" hidden></div>
            <div class="flex items-start gap-2 text-xs text-slate-500"><x-app-icon name="receipt" class="mt-0.5 size-4 shrink-0" /><span>Output<br><span data-export-filename class="font-medium text-slate-800">laporan-keuangan-{{ $filters['date_from'] }}-{{ $filters['date_to'] }}.pdf</span></span></div>
            <button type="submit" data-export-submit class="flex min-h-11 w-full items-center justify-center gap-2 rounded-full bg-slate-950 px-4 text-sm font-semibold text-white transition hover:bg-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 disabled:cursor-wait disabled:opacity-60"><x-app-icon name="upload" class="size-4 rotate-180" /><span data-export-submit-label>Ekspor laporan</span></button>
        </form>
    </div>
</details>
