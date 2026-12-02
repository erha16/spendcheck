@extends('layouts.app')
@section('title', 'Audit log')
@section('breadcrumb', 'Audit log')
@section('content')
<div>
    <h1 class="text-3xl font-semibold">Audit log</h1>
    <p class="mt-2 text-sm text-slate-600">Catatan aktivitas penting; log tidak dapat diedit dari aplikasi.</p>
</div>

<div class="mt-6 rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
    <form id="audit-logs-filter-form" method="GET" action="{{ route('admin.audit-logs.index') }}" class="flex gap-2">
        <label class="min-w-0 flex-1">
            <span class="sr-only">Cari aktivitas, modul, pengguna, atau deskripsi</span>
            <input name="search" value="{{ $search }}" placeholder="Cari aktivitas, pengguna, atau deskripsi..." class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600">
        </label>
        <button type="submit" class="min-h-11 rounded-xl border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600">Cari</button>
    </form>

    <div class="mt-3 flex flex-wrap items-center gap-2">
        <details data-viewport-popover data-popover-mobile="sheet" data-popover-align="end">
            <summary data-popover-trigger aria-label="Buka filter audit log{{ $activeFilterCount > 0 ? ', '.$activeFilterCount.' filter aktif' : '' }}" aria-haspopup="dialog" aria-expanded="false" class="relative inline-flex min-h-11 cursor-pointer list-none items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-brand-300 hover:bg-brand-50 [&::-webkit-details-marker]:hidden">
                <x-app-icon name="sliders" class="size-4" />Filter
                @if($activeFilterCount > 0)
                    <span class="flex size-5 items-center justify-center rounded-full bg-brand-100 text-xs font-semibold text-brand-900">{{ $activeFilterCount }}</span>
                @endif
            </summary>
            <button type="button" data-popover-backdrop class="app-viewport-popover-backdrop" aria-label="Tutup filter audit log" tabindex="-1" hidden></button>
            <div data-popover-panel role="dialog" aria-label="Filter audit log" tabindex="-1" hidden class="app-viewport-popover">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-base font-semibold text-slate-900">Filter audit log</h2>
                    <button type="button" data-popover-close aria-label="Tutup filter audit log" class="app-overlay-close"><x-app-icon name="close" class="size-4" /></button>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <label class="block sm:col-span-2">
                        <span class="mb-1.5 block text-xs font-semibold text-slate-600">Modul</span>
                        <select form="audit-logs-filter-form" name="module" class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600">
                            <option value="">Semua modul</option>
                            @foreach($modules as $moduleOption)
                                <option value="{{ $moduleOption }}" @selected($module === $moduleOption)>{{ $moduleOption }}</option>
                            @endforeach
                        </select>
                    </label>
                    <x-date-picker id="audit-log-from" name="from" :value="$from" label="Dari tanggal" form="audit-logs-filter-form" :required="false" />
                    <x-date-picker id="audit-log-to" name="to" :value="$to" label="Sampai tanggal" form="audit-logs-filter-form" :required="false" />
                </div>
                <div class="mt-4 flex items-center gap-3">
                    <button form="audit-logs-filter-form" type="submit" class="min-h-11 flex-1 rounded-xl bg-brand-800 px-4 text-sm font-semibold text-white transition hover:bg-brand-900">Terapkan filter</button>
                    <a href="{{ route('admin.audit-logs.index') }}" class="flex min-h-11 items-center rounded-xl px-4 text-sm font-medium text-slate-600 transition hover:bg-slate-100">Reset</a>
                </div>
            </div>
        </details>
        @if($activeFilterCount > 0)
            <a href="{{ route('admin.audit-logs.index', $search !== '' ? ['search' => $search] : []) }}" class="inline-flex min-h-10 items-center rounded-full bg-brand-50 px-3 text-xs font-medium text-brand-900 hover:bg-brand-100">{{ $activeFilterCount }} filter aktif <span class="ml-1.5" aria-hidden="true">×</span><span class="sr-only">, hapus filter</span></a>
        @endif
    </div>
</div>

<div class="mt-6 grid gap-3 xl:hidden">
    @forelse($auditLogs as $log)
        <article class="rounded-2xl border border-slate-200 bg-white p-4">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div class="min-w-0"><p class="font-semibold text-slate-900">{{ $log->action }}</p><p class="mt-1 text-xs text-slate-500">{{ $log->created_at?->format('d M Y H:i') }}</p></div>
                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700">{{ $log->module }}</span>
            </div>
            <dl class="mt-4 grid grid-cols-1 gap-3 border-t border-slate-100 pt-3 sm:grid-cols-2">
                <div><dt class="text-xs font-medium text-slate-500">Pengguna</dt><dd class="mt-1 break-words text-sm text-slate-800">{{ $log->user?->name ?? 'Sistem/anonim' }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-xs font-medium text-slate-500">Deskripsi</dt><dd class="mt-1 break-words text-sm text-slate-800">{{ $log->description }}</dd></div>
            </dl>
        </article>
    @empty
        <div class="rounded-2xl border border-slate-200 bg-white px-4 py-10 text-center text-sm text-slate-500">@if($search !== '' || $activeFilterCount > 0)Tidak ada aktivitas yang cocok dengan filter ini. <a href="{{ route('admin.audit-logs.index') }}" class="font-medium text-brand-800 underline">Hapus filter</a>@else Belum ada aktivitas.@endif</div>
    @endforelse
</div>

<div role="region" aria-label="Log audit aktivitas, tabel dapat digulir horizontal" tabindex="0" class="mt-6 hidden overflow-x-auto rounded-2xl border border-slate-200 bg-white xl:block">
    <table class="min-w-full text-left text-sm">
        <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-4 py-3">Waktu</th><th class="px-4 py-3">Pengguna</th><th class="px-4 py-3">Aktivitas</th><th class="px-4 py-3">Modul</th><th class="px-4 py-3">Deskripsi</th></tr></thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($auditLogs as $log)
                <tr><td class="whitespace-nowrap px-4 py-3">{{ $log->created_at?->format('d M Y H:i') }}</td><td class="px-4 py-3">{{ $log->user?->name ?? 'Sistem/anonim' }}</td><td class="px-4 py-3">{{ $log->action }}</td><td class="px-4 py-3">{{ $log->module }}</td><td class="max-w-lg break-words px-4 py-3">{{ $log->description }}</td></tr>
            @empty
                <tr><td colspan="5" class="px-4 py-10 text-center text-slate-500">@if($search !== '' || $activeFilterCount > 0)Tidak ada aktivitas yang cocok dengan filter ini. <a href="{{ route('admin.audit-logs.index') }}" class="font-medium text-brand-800 underline">Hapus filter</a>@else Belum ada aktivitas.@endif</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-5">{{ $auditLogs->links() }}</div>
@endsection
