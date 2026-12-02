@extends('layouts.app')

@section('title', 'Pengguna')
@section('breadcrumb', 'Pengguna')

@section('content')
    @php
        $activeFilterCount = collect(request()->only(['department_id', 'role_id', 'status']))
            ->filter(fn ($value) => filled($value))
            ->count();
        $hasActiveFilters = $activeFilterCount > 0 || filled(request('search'));
    @endphp

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-3xl font-semibold">Pengguna</h1>
            <p class="mt-2 text-sm text-slate-600">Kelola akun dan akses pengguna SpendCheck.</p>
        </div>
        @can('users.create')
            <a href="{{ route('admin.users.create') }}" class="app-quick-action"><x-app-icon name="plus" class="size-[1.125rem]" />Tambah pengguna</a>
        @endcan
    </div>

    <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
        <form id="admin-users-filter-form" method="GET" action="{{ route('admin.users.index') }}" class="flex gap-2">
            <label class="min-w-0 flex-1">
                <span class="sr-only">Cari nama atau email</span>
                <input name="search" value="{{ request('search') }}" placeholder="Cari nama atau email" class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600">
            </label>
            <button type="submit" class="min-h-11 rounded-xl border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600">Cari</button>
        </form>

        <div class="mt-3 flex flex-wrap items-center gap-2">
            <details data-custom-selects data-viewport-popover data-popover-mobile="sheet" data-popover-align="end">
                <summary data-popover-trigger aria-label="Buka filter pengguna{{ $activeFilterCount > 0 ? ', '.$activeFilterCount.' filter aktif' : '' }}" aria-haspopup="dialog" aria-expanded="false" class="relative inline-flex min-h-11 cursor-pointer list-none items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-brand-300 hover:bg-brand-50 [&::-webkit-details-marker]:hidden">
                    <x-app-icon name="sliders" class="size-4" />Filter
                    @if($activeFilterCount > 0)
                        <span class="flex size-5 items-center justify-center rounded-full bg-brand-100 text-xs font-semibold text-brand-900">{{ $activeFilterCount }}</span>
                    @endif
                </summary>
                <button type="button" data-popover-backdrop class="app-viewport-popover-backdrop" aria-label="Tutup filter pengguna" tabindex="-1" hidden></button>
                <div data-popover-panel role="dialog" aria-label="Filter pengguna" tabindex="-1" hidden class="app-viewport-popover">
                    <div class="mb-4 flex items-center justify-between">
                        <h2 class="text-base font-semibold text-slate-900">Filter pengguna</h2>
                        <button type="button" data-popover-close aria-label="Tutup filter pengguna" class="app-overlay-close"><x-app-icon name="close" class="size-4" /></button>
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <label class="block">
                            <span class="mb-1.5 block text-xs font-semibold text-slate-600">Unit kerja</span>
                            <select form="admin-users-filter-form" name="department_id" class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600">
                                <option value="">Semua unit</option>
                                @foreach($departments as $department)
                                    <option value="{{ $department->id }}" @selected((string) request('department_id') === (string) $department->id)>{{ $department->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block">
                            <span class="mb-1.5 block text-xs font-semibold text-slate-600">Role</span>
                            <select form="admin-users-filter-form" name="role_id" class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600">
                                <option value="">Semua role</option>
                                @foreach($roles as $role)
                                    <option value="{{ $role->id }}" @selected((string) request('role_id') === (string) $role->id)>{{ $role->display_name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block sm:col-span-2">
                            <span class="mb-1.5 block text-xs font-semibold text-slate-600">Status</span>
                            <select form="admin-users-filter-form" name="status" class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600">
                                <option value="">Semua status</option>
                                <option value="active" @selected(request('status') === 'active')>Aktif</option>
                                <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
                            </select>
                        </label>
                    </div>
                    <div class="mt-4 flex items-center gap-3">
                        <button form="admin-users-filter-form" type="submit" class="min-h-11 flex-1 rounded-xl bg-brand-800 px-4 text-sm font-semibold text-white transition hover:bg-brand-900">Terapkan filter</button>
                        <a href="{{ route('admin.users.index') }}" class="flex min-h-11 items-center rounded-xl px-4 text-sm font-medium text-slate-600 transition hover:bg-slate-100">Reset</a>
                    </div>
                </div>
            </details>
            @if($activeFilterCount > 0)
                <a href="{{ route('admin.users.index', request()->only('search')) }}" class="min-h-10 inline-flex items-center rounded-full bg-brand-50 px-3 text-xs font-medium text-brand-900 hover:bg-brand-100">{{ $activeFilterCount }} filter aktif <span class="ml-1.5" aria-hidden="true">×</span><span class="sr-only">, hapus filter</span></a>
            @endif
        </div>
    </div>

    <div class="mt-5 grid gap-3 xl:hidden">
        @forelse($users as $user)
            <article class="rounded-2xl border border-slate-200 bg-white p-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0"><h2 class="break-words font-semibold text-slate-900">{{ $user->name }}</h2><p class="mt-1 break-all text-sm text-slate-500">{{ $user->email }}</p></div>
                    <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-medium {{ $user->is_active ? 'bg-success-soft text-success-text' : 'bg-slate-100 text-slate-600' }}">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                </div>
                <dl class="mt-4 grid grid-cols-1 gap-3 border-t border-slate-100 pt-3 sm:grid-cols-2">
                    <div class="min-w-0"><dt class="text-xs font-medium text-slate-500">Unit kerja</dt><dd class="mt-1 break-words text-sm text-slate-800">{{ $user->department?->name ?? 'Belum ditetapkan' }}</dd></div>
                    <div class="min-w-0"><dt class="text-xs font-medium text-slate-500">Role</dt><dd class="mt-1 break-words text-sm text-slate-800">{{ $user->roles->pluck('display_name')->join(', ') ?: 'Belum ditetapkan' }}</dd></div>
                </dl>
                <div class="mt-3 border-t border-slate-100 pt-3"><a class="inline-flex min-h-11 items-center rounded-xl px-3 text-sm font-medium text-brand-800 hover:bg-brand-50" href="{{ route('admin.users.show', $user) }}">Detail<span class="sr-only"> pengguna {{ $user->name }}</span></a></div>
            </article>
        @empty
            <div class="rounded-2xl border border-slate-200 bg-white px-4 py-10 text-center text-sm text-slate-500">
                @if($hasActiveFilters)
                    <p>Tidak ada pengguna yang cocok dengan pencarian atau filter.</p>
                    <a href="{{ route('admin.users.index') }}" class="mt-2 inline-flex min-h-11 items-center rounded-xl px-3 font-medium text-brand-800 underline">Hapus pencarian dan filter</a>
                @else
                    <p>Belum ada pengguna.</p>
                    @can('users.create')<a href="{{ route('admin.users.create') }}" class="mt-2 inline-flex min-h-11 items-center rounded-xl px-3 font-medium text-brand-800 underline">Tambah pengguna</a>@endcan
                @endif
            </div>
        @endforelse
    </div>

    <div role="region" aria-label="Daftar pengguna, tabel dapat digulir horizontal" tabindex="0" class="mt-5 hidden overflow-x-auto rounded-2xl border border-slate-200 bg-white xl:block">
        <table class="min-w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr><th class="px-4 py-3">Pengguna</th><th class="px-4 py-3">Unit kerja</th><th class="px-4 py-3">Role</th><th class="px-4 py-3">Status</th><th class="px-4 py-3"><span class="sr-only">Aksi</span></th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($users as $user)
                    <tr>
                        <td class="px-4 py-4"><p class="font-medium">{{ $user->name }}</p><p class="text-slate-500">{{ $user->email }}</p></td>
                        <td class="px-4 py-4">{{ $user->department?->name ?? '—' }}</td>
                        <td class="px-4 py-4">{{ $user->roles->pluck('display_name')->join(', ') ?: '—' }}</td>
                        <td class="px-4 py-4"><span class="rounded-full px-2.5 py-1 text-xs {{ $user->is_active ? 'bg-success-soft text-success-text' : 'bg-slate-100 text-slate-600' }}">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td class="px-4 py-4 text-right"><a class="font-medium text-success-text" href="{{ route('admin.users.show', $user) }}">Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-10 text-center text-slate-500">
                        @if($hasActiveFilters)
                            <p>Tidak ada pengguna yang cocok dengan pencarian atau filter.</p>
                            <a href="{{ route('admin.users.index') }}" class="mt-2 inline-flex min-h-11 items-center rounded-xl px-3 font-medium text-brand-800 underline">Hapus pencarian dan filter</a>
                        @else
                            <p>Belum ada pengguna.</p>
                            @can('users.create')<a href="{{ route('admin.users.create') }}" class="mt-2 inline-flex min-h-11 items-center rounded-xl px-3 font-medium text-brand-800 underline">Tambah pengguna</a>@endcan
                        @endif
                    </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-5">{{ $users->links() }}</div>
@endsection
