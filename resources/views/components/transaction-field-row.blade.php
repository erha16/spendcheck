@props(['icon', 'label'])

<div {{ $attributes->class(['flex min-h-14 items-center gap-3 px-3 sm:px-4']) }}>
    <x-app-icon :name="$icon" class="size-5 shrink-0 text-brand-primary" />
    <span class="w-24 shrink-0 text-sm text-text-muted">{{ $label }}</span>
    <div class="min-w-0 flex-1">{{ $slot }}</div>
</div>
