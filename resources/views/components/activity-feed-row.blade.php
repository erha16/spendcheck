@props([
    'href' => null,
    'icon' => 'receipt',
    'iconTone' => 'bg-surface-sunken text-text-secondary',
    'amount' => null,
    'amountTone' => 'text-text-primary',
    'status' => null,
])

<li class="py-3 sm:py-4">
    @if($href)
        <a href="{{ $href }}" class="-mx-2 flex min-w-0 items-start gap-3 rounded-control px-2 py-1.5 transition-colors hover:bg-surface-sunken focus-visible:outline-offset-1 sm:items-center sm:gap-4">
    @else
        <div class="flex min-w-0 items-start gap-3 sm:items-center sm:gap-4">
    @endif
        <span class="mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-control {{ $iconTone }}"><x-app-icon :name="$icon" class="size-[1.125rem]" /></span>
        <span class="min-w-0 flex-1">
            <span class="block truncate text-sm font-semibold text-text-primary">{{ $title }}</span>
            <span class="mt-1 block truncate text-xs text-text-muted">{{ $meta }}</span>
        </span>
        <span class="w-[42%] max-w-44 shrink-0 text-right">
            <span class="block truncate text-sm font-semibold tabular-nums {{ $amountTone }}">{{ $amount }}</span>
            <span class="mt-1 block truncate text-xs text-text-muted">{{ $time }}@if($status) | {{ $status }}@endif</span>
        </span>
    @if($href)
        </a>
    @else
        </div>
    @endif
</li>
