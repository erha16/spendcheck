@props(['id', 'name', 'value', 'label', 'form' => null, 'required' => true])

@php($panelId = $id.'-calendar')
@php($errorId = $id.'-error')
@php($hasError = $errors->has($name))

<div data-transaction-date-picker class="w-full">
    <span class="mb-1 block text-xs font-medium text-slate-600">{{ $label }}</span>
    <input id="{{ $id }}" type="date" name="{{ $name }}" @if($form) form="{{ $form }}" @endif @required($required) value="{{ $value }}" @if($hasError) aria-invalid="true" aria-describedby="{{ $errorId }}" @endif class="sr-only" data-date-only-picker aria-hidden="true" tabindex="-1">
    <button type="button" data-date-picker-toggle data-date-picker-label="{{ $label }}" aria-label="{{ $label }}" aria-haspopup="dialog" aria-expanded="false" aria-controls="{{ $panelId }}" @if($hasError) aria-invalid="true" aria-describedby="{{ $errorId }}" @endif class="min-h-11 app-date-time-trigger {{ $hasError ? 'border-danger focus-visible:ring-danger' : '' }}">
        <span data-date-picker-value>Pilih tanggal</span>
        <x-app-icon name="chevron" class="size-4 -rotate-90 text-slate-400" />
    </button>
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
    </div>
    @error($name)<p id="{{ $errorId }}" role="alert" class="mt-1 text-sm text-danger-text">{{ $message }}</p>@enderror
</div>
