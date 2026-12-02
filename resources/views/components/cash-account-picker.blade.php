@props([
    'id',
    'name',
    'accounts',
    'selected' => null,
    'label' => 'Pilih akun kas',
    'required' => true,
])

@php($selectedAccount = $accounts->firstWhere('id', $selected))

<div data-account-picker>
    <select name="{{ $name }}" aria-label="Akun kas" data-account-select class="sr-only" @required($required)>
        <option value="">{{ $label }}</option>
        @foreach($accounts as $account)
            <option value="{{ $account->id }}" @selected((string) $selected === (string) $account->id)>{{ $account->name }}</option>
        @endforeach
    </select>
    <button type="button" data-open-account-picker aria-haspopup="dialog" aria-controls="{{ $id }}-dialog" class="app-form-select-trigger w-full">
        <span class="app-form-select-value" data-account-trigger-label>{{ $selectedAccount?->name ?? $label }}</span>
        <span class="app-form-select-chevron" aria-hidden="true"></span>
    </button>
    <x-overlay-panel data-account-popover id="{{ $id }}-dialog" label="{{ $label }}" labelledby="{{ $id }}-title" mobile="sheet" desktop="popover" align="end" return-focus="[data-open-account-picker]">
        <header class="mb-3">
            <span class="mx-auto mb-3 block h-1.5 w-10 rounded-full bg-slate-300 sm:hidden" aria-hidden="true"></span>
            <div class="flex items-center justify-between gap-3">
                <h2 id="{{ $id }}-title" class="text-base font-semibold text-slate-950">{{ $label }}</h2>
                <button type="button" data-popover-close class="app-overlay-close" aria-label="Tutup"><x-app-icon name="close" class="size-4" /></button>
            </div>
        </header>
        <div class="app-overlay-scroll space-y-1">
            @foreach($accounts as $account)
                <button type="button" data-account-option data-account-id="{{ $account->id }}" data-account-name="{{ $account->name }}" class="grid min-h-14 w-full grid-cols-[minmax(0,1fr)_auto] items-center gap-3 rounded-xl px-3 text-left text-sm font-medium hover:bg-brand-50">
                    <span class="flex min-w-0 items-center gap-3"><x-app-icon :name="$account->type === 'bank' ? 'bank' : 'cash'" class="size-5 shrink-0 text-brand-700" /><span class="truncate">{{ $account->name }}</span></span>
                    <span class="flex flex-col items-end gap-0.5 text-right leading-tight">
                        @if(isset($account->display_balance))<span class="whitespace-nowrap text-xs font-semibold text-slate-500">Rp {{ number_format((float) $account->display_balance, 0, ',', '.') }}</span>@endif
                        <span data-account-selected-label hidden class="whitespace-nowrap text-[0.68rem] font-semibold text-brand-700">Dipilih</span>
                    </span>
                </button>
            @endforeach
        </div>
    </x-overlay-panel>
</div>
