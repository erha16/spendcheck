@extends('layouts.app')
@section('title', 'Unit kerja')
@section('breadcrumb', 'Unit kerja')
@section('content')
<div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end"><div><h1 class="text-3xl font-semibold">Unit kerja</h1><p class="mt-2 text-sm text-slate-600">Kelola unit dan status penggunaannya.</p></div>@can('departments.manage')<a href="{{ route('admin.departments.create') }}" class="app-quick-action"><x-app-icon name="plus" class="size-[1.125rem]" />Tambah unit</a>@endcan</div>

<div class="mt-6 rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
    <form method="GET" action="{{ route('admin.departments.index') }}" class="flex gap-2">
        <label class="min-w-0 flex-1"><span class="sr-only">Cari kode atau nama unit</span><input id="department-search" name="search" value="{{ $search }}" placeholder="Cari kode atau nama unit..." class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600"></label>
        <button type="submit" class="min-h-11 rounded-xl border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cari</button>
        @if($search !== '')<a href="{{ route('admin.departments.index') }}" class="inline-flex min-h-11 items-center rounded-xl px-3 text-sm font-medium text-slate-600 hover:bg-slate-100">Hapus</a>@endif
    </form>
</div>

<div class="mt-5 grid gap-3 xl:hidden">
    @forelse($departments as $department)
        <article class="rounded-2xl border border-slate-200 bg-white p-4">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0"><p class="text-xs font-medium text-slate-500">Kode unit</p><p class="mt-1 font-semibold text-slate-900">{{ $department->code }}</p></div>
                <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-medium {{ $department->is_active ? 'bg-success-soft text-success-text' : 'bg-slate-100 text-slate-600' }}">{{ $department->is_active ? 'Aktif' : 'Nonaktif' }}</span>
            </div>
            <dl class="mt-4 grid grid-cols-2 gap-3 border-t border-slate-100 pt-3">
                <div class="min-w-0"><dt class="text-xs font-medium text-slate-500">Nama unit</dt><dd class="mt-1 break-words text-sm font-medium text-slate-900">{{ $department->name }}</dd></div>
                <div><dt class="text-xs font-medium text-slate-500">Pengguna</dt><dd class="mt-1 text-sm text-slate-900">{{ $department->users_count }}</dd></div>
            </dl>
            @can('departments.manage')
                <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3">
                    <a href="{{ route('admin.departments.edit', $department) }}" class="inline-flex min-h-11 items-center rounded-xl px-3 text-sm font-medium text-brand-800 hover:bg-brand-50">Edit</a>
                    <form method="POST" action="{{ route('admin.departments.status.update', $department) }}">@csrf @method('PATCH')<input type="hidden" name="is_active" value="{{ $department->is_active ? 0 : 1 }}"><button type="submit" class="min-h-11 rounded-xl px-3 text-sm font-medium text-slate-700 hover:bg-slate-100">{{ $department->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
                </div>
            @endcan
        </article>
    @empty
        <div class="rounded-2xl border border-slate-200 bg-white px-4 py-10 text-center text-sm text-slate-500">@if($search !== '')Tidak ada unit kerja yang cocok dengan pencarian “{{ $search }}”. <a href="{{ route('admin.departments.index') }}" class="font-medium text-brand-800 underline">Hapus pencarian</a>@else Belum ada unit kerja.@endif</div>
    @endforelse
</div>

<div role="region" aria-label="Daftar unit kerja, tabel dapat digulir horizontal" tabindex="0" class="mt-5 hidden overflow-x-auto rounded-2xl border border-slate-200 bg-white xl:block">
    <table class="min-w-full text-left text-sm"><thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-4 py-3">Kode</th><th class="px-4 py-3">Nama</th><th class="px-4 py-3">Pengguna</th><th class="px-4 py-3">Status</th><th class="px-4 py-3"><span class="sr-only">Aksi</span></th></tr></thead><tbody class="divide-y divide-slate-100">
        @forelse($departments as $department)
            <tr><td class="px-4 py-4">{{ $department->code }}</td><td class="px-4 py-4 font-medium">{{ $department->name }}</td><td class="px-4 py-4">{{ $department->users_count }}</td><td class="px-4 py-4"><span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $department->is_active ? 'bg-success-soft text-success-text' : 'bg-slate-100 text-slate-600' }}">{{ $department->is_active ? 'Aktif' : 'Nonaktif' }}</span></td><td class="whitespace-nowrap px-4 py-4 text-right">@can('departments.manage')<a href="{{ route('admin.departments.edit', $department) }}" class="text-brand-800">Edit</a><form class="ml-3 inline" method="POST" action="{{ route('admin.departments.status.update', $department) }}">@csrf @method('PATCH')<input type="hidden" name="is_active" value="{{ $department->is_active ? 0 : 1 }}"><button type="submit" class="min-h-11 text-slate-600">{{ $department->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>@endcan</td></tr>
        @empty
            <tr><td colspan="5" class="px-4 py-10 text-center text-slate-500">@if($search !== '')Tidak ada unit kerja yang cocok dengan pencarian “{{ $search }}”. <a href="{{ route('admin.departments.index') }}" class="font-medium text-brand-800 underline">Hapus pencarian</a>@else Belum ada unit kerja.@endif</td></tr>
        @endforelse
    </tbody></table>
</div>

<div class="mt-5">{{ $departments->links() }}</div>
@endsection
