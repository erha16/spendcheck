@props([
    'id',
    'label',
    'labelledby' => null,
    'mobile' => 'none',
    'desktop' => 'popover',
    'align' => 'end',
    'returnFocus' => null,
    'panelClass' => '',
])

<details
    data-viewport-popover
    data-popover-mobile="{{ $mobile }}"
    data-popover-desktop="{{ $desktop }}"
    data-popover-align="{{ $align }}"
    @if ($returnFocus) data-popover-return-focus="{{ $returnFocus }}" @endif
    {{ $attributes }}
>
    <summary class="sr-only list-none [&::-webkit-details-marker]:hidden" data-popover-trigger aria-controls="{{ $id }}" aria-haspopup="dialog">{{ $label }}</summary>
    <div class="app-overlay-backdrop" data-popover-backdrop aria-hidden="true" hidden></div>
    <div
        id="{{ $id }}"
        data-popover-panel
        role="dialog"
        @if ($labelledby) aria-labelledby="{{ $labelledby }}" @else aria-label="{{ $label }}" @endif
        tabindex="-1"
        class="app-overlay-panel {{ $panelClass }}"
        hidden
    >{{ $slot }}</div>
</details>
