@props(['label', 'value', 'tone' => 'text-slate-950'])

<article data-report-widget="metric" {{ $attributes->class(['rounded-2xl border border-slate-200 bg-white p-5 sm:p-6']) }}>
    <p class="text-sm text-slate-500">{{ $label }}</p>
    <p class="mt-2 text-xl font-semibold {{ $tone }}">{{ $value }}</p>
</article>
