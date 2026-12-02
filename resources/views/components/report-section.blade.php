@props(['title', 'description', 'widget'])

<section data-report-widget="{{ $widget }}" {{ $attributes->class(['mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white']) }}>
    <div class="border-b border-slate-100 px-5 py-4">
        <h2 class="font-semibold text-slate-950">{{ $title }}</h2>
        <p class="mt-1 text-xs leading-5 text-slate-500">{{ $description }}</p>
    </div>
    {{ $slot }}
    @isset($footer)
        <div class="border-t border-slate-100 p-4">{{ $footer }}</div>
    @endisset
</section>
