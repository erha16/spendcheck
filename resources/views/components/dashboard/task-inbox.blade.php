@props(['inbox', 'statusLabels', 'rupiah', 'class' => ''])

<section data-dashboard-widget="task-inbox" aria-labelledby="tasks-title" {{ $attributes->class(['min-w-0 self-start rounded-3xl border border-slate-200 bg-white p-4 sm:p-5', $class]) }}>
    <div class="flex items-start justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <h2 id="tasks-title" class="text-lg font-semibold text-slate-950">Kotak tugas</h2>
                <span class="rounded-full bg-brand-50 px-2.5 py-1 text-xs font-semibold text-brand-900">{{ number_format($inbox['count'], 0, ',', '.') }}</span>
            </div>
            <p class="mt-1 text-sm text-slate-500">Pekerjaan yang perlu ditindaklanjuti.</p>
        </div>
    </div>

    @if($inbox['items'] !== [])
        <ul class="mt-3 divide-y divide-slate-100">
            @foreach($inbox['items'] as $task)
                <li>
                    <a href="{{ $task['url'] }}" class="flex min-h-14 items-center justify-between gap-3 py-2 transition-colors hover:bg-slate-50">
                        <span class="min-w-0">
                            <span class="block truncate text-sm font-semibold text-slate-900">{{ $task['action'] }} · {{ $task['title'] ?: $task['reference'] }}</span>
                            <span class="mt-1 block truncate text-xs text-slate-500">{{ $task['reference'] }}@if($task['due_date']) · Tenggat {{ $task['due_date'] }}@endif</span>
                        </span>
                        <span class="shrink-0 text-right">
                            <span class="block text-sm font-semibold text-slate-800">{{ $rupiah($task['amount']) }}</span>
                            <span class="mt-1 block text-xs text-slate-500">{{ $statusLabels[$task['status']] ?? $task['status'] }}</span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
        @if($inbox['count'] > count($inbox['items']))
            <p class="mt-3 text-xs text-slate-500">Menampilkan {{ count($inbox['items']) }} tugas terdekat dari {{ number_format($inbox['count'], 0, ',', '.') }}.</p>
        @endif
    @else
        <div class="mt-3 rounded-2xl bg-slate-50 px-4 py-3 text-center">
            <p class="text-sm font-medium text-slate-800">Semua tugas beres</p>
            <p class="mt-1 text-xs text-slate-500">Belum ada pekerjaan yang menunggu tindakan.</p>
        </div>
    @endif
</section>
