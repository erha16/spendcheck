@props([
    'contentClass' => 'mx-auto flex w-full max-w-app flex-col gap-2 px-4 py-3 sm:px-6 lg:mx-0 lg:w-auto lg:flex-row lg:gap-2 lg:px-0 lg:py-0',
    'preview' => false,
])

@php
    $wrapperClasses = $preview
        ? 'absolute inset-x-0 bottom-0 z-sticky border-t border-border-subtle bg-surface/95 shadow-sticky-footer backdrop-blur'
        : 'fixed inset-x-0 bottom-[calc(4rem+env(safe-area-inset-bottom))] z-sticky border-t border-border-subtle bg-surface/95 shadow-sticky-footer backdrop-blur lg:static lg:flex lg:justify-end lg:border-0 lg:bg-transparent lg:pt-2 lg:shadow-none lg:backdrop-blur-0';
@endphp

<div data-form-action-bar @if($preview) data-form-action-bar-preview @endif {{ $attributes->merge(['class' => $wrapperClasses]) }}>
    <div class="{{ $contentClass }}">{{ $slot }}</div>
</div>
