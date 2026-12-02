@props([
    'id',
    'value',
    'label' => 'Tanggal dan waktu kejadian',
    'layout' => 'stacked',
    'max' => null,
    'name' => 'occurred_at',
    'errorKey' => null,
    'errorBag' => 'default',
])

@php
    $panelId = $id.'-calendar';
    $validationKey = $errorKey ?? trim(preg_replace('/\[([^\]]+)\]/', '.$1', $name), '.');
    $errorMessage = $errors->getBag($errorBag)->first($validationKey);
    $errorId = $id.'-error';
@endphp

<div data-transaction-date-picker class="w-full">
    @if ($layout === 'row')
        <x-transaction-field-row icon="history" :label="$label">
            <input id="{{ $id }}" type="datetime-local" name="{{ $name }}" required value="{{ $value }}" @if($max) max="{{ $max }}" @endif class="sr-only" data-transaction-datetime aria-hidden="true" tabindex="-1">
            <button id="{{ $id }}-trigger" type="button" data-date-picker-toggle data-date-picker-label="{{ $label }}" aria-label="{{ $label }}" aria-haspopup="dialog" aria-expanded="false" aria-controls="{{ $panelId }}" @if($errorMessage) aria-invalid="true" aria-describedby="{{ $errorId }}" @endif class="min-h-11 app-date-time-trigger app-date-time-trigger-row">
                <span data-date-picker-value>Pilih tanggal dan waktu</span>
            </button>
        </x-transaction-field-row>
    @else
        <div>
            <span class="mb-1 block text-xs font-medium text-slate-600">{{ $label }}</span>
            <input id="{{ $id }}" type="datetime-local" name="{{ $name }}" required value="{{ $value }}" @if($max) max="{{ $max }}" @endif class="sr-only" data-transaction-datetime aria-hidden="true" tabindex="-1">
            <button id="{{ $id }}-trigger" type="button" data-date-picker-toggle data-date-picker-label="{{ $label }}" aria-label="{{ $label }}" aria-haspopup="dialog" aria-expanded="false" aria-controls="{{ $panelId }}" @if($errorMessage) aria-invalid="true" aria-describedby="{{ $errorId }}" @endif class="min-h-11 app-date-time-trigger">
                <span data-date-picker-value>Pilih tanggal dan waktu</span>
                <x-app-icon name="chevron" class="size-4 -rotate-90 text-slate-400" />
            </button>
        </div>
    @endif

    <div id="{{ $panelId }}" data-date-picker-panel role="dialog" aria-labelledby="{{ $id }}-calendar-title" class="app-date-picker-panel" hidden>
        <div class="flex items-center justify-between gap-3">
            <h3 id="{{ $id }}-calendar-title" data-date-picker-month class="text-sm font-semibold capitalize text-slate-900"></h3>
            <div class="flex items-center gap-1">
                <button type="button" data-calendar-previous aria-label="Bulan sebelumnya" class="app-date-picker-nav"><x-app-icon name="chevron" class="size-4 rotate-90" /></button>
                <button type="button" data-calendar-next aria-label="Bulan berikutnya" class="app-date-picker-nav"><x-app-icon name="chevron" class="size-4 -rotate-90" /></button>
            </div>
        </div>
        <div class="mt-3 grid grid-cols-7 gap-1 text-center text-[0.68rem] font-semibold uppercase tracking-wide text-slate-400" aria-hidden="true"><span>Min</span><span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span></div>
        <div data-date-picker-days class="mt-1 grid grid-cols-7 gap-1" role="group" aria-label="Pilih tanggal"></div>
        <div class="mt-4 border-t border-slate-200 pt-3">
            <div class="flex items-center justify-between gap-3">
                <span class="text-sm font-medium text-slate-600">Waktu</span>
                <button type="button" data-date-picker-time-toggle aria-expanded="false" aria-controls="{{ $id }}-time-options" class="app-time-picker-toggle"><span data-date-picker-time-value>00:00</span><x-app-icon name="clock" class="size-4 text-slate-500" /></button>
            </div>
            <div id="{{ $id }}-time-options" data-date-picker-time-options hidden class="app-time-picker-options">
                <div><span class="app-time-picker-label">Jam</span><div data-time-hours class="app-time-picker-list" role="listbox" aria-label="Pilih jam"></div></div>
                <div><span class="app-time-picker-label">Menit</span><div data-time-minutes class="app-time-picker-list" role="listbox" aria-label="Pilih menit"></div></div>
            </div>
        </div>
    </div>

    @if($errorMessage)
        <p id="{{ $errorId }}" role="alert" class="mt-1 text-sm text-danger-text">{{ $errorMessage }}</p>
    @endif
</div>
