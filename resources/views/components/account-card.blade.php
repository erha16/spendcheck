@props(['account', 'href', 'balance', 'selected' => false])

<a href="{{ $href }}" @if($selected) aria-current="true" @endif class="min-w-0 rounded-card border border-border-subtle p-3 transition-colors sm:p-4 {{ $selected ? 'bg-brand-subtle ring-1 ring-brand-border' : 'bg-surface hover:bg-brand-subtle' }}">
    <div class="flex items-center gap-2">
        <span class="flex size-8 shrink-0 items-center justify-center rounded-control {{ $selected ? 'bg-surface text-brand-primary' : 'bg-brand-subtle text-brand-primary' }}">
            <x-app-icon :name="$account->type === 'bank' ? 'bank' : 'cash'" class="size-4" />
        </span>
        <span class="truncate text-xs font-medium text-text-secondary">{{ $account->type === 'bank' ? 'Rekening bank' : 'Uang tunai' }}</span>
        @if(! $account->is_active)
            <span class="shrink-0 rounded-full bg-slate-100 px-2 py-0.5 text-[0.6rem] font-medium text-slate-500">Nonaktif</span>
        @endif
    </div>
    <p class="mt-3 truncate text-sm font-semibold text-text-primary">{{ $account->name }}</p>
    <p class="mt-1 break-words text-base font-semibold tabular-nums text-text-primary sm:text-lg">{{ $balance }}</p>
</a>
