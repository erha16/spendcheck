@extends('layouts.app')
@section('title', $definition['label'])
@section('breadcrumb', 'Master data / '.$definition['label'])
@section('content')
<div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
    <div><h1 class="text-3xl font-semibold">{{ $definition['label'] }}</h1><p class="mt-2 text-sm text-slate-600">Kelola data {{ strtolower($definition['label']) }} dan status penggunaannya.</p></div>
    @can(str_replace('-', '_', $resource).'.manage')<a href="{{ route('admin.master.create', ['resource' => $resource]) }}" class="app-quick-action"><x-app-icon name="plus" class="size-[1.125rem]" />Tambah {{ strtolower($definition['label']) }}</a>@endcan
</div>

<div class="mt-6 rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
    <form method="GET" class="flex flex-col gap-2 sm:flex-row">
        <label class="min-w-0 flex-1">
            <span class="sr-only">Cari {{ strtolower($definition['label']) }}</span>
            <input id="master-search" name="search" value="{{ $search }}" placeholder="Cari {{ strtolower($definition['label']) }}..." class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600">
        </label>
        <div class="flex gap-2">
            <button type="submit" class="min-h-11 flex-1 rounded-xl border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600 sm:flex-none">Cari</button>
            @if ($search !== '')<a href="{{ route('admin.master.index', ['resource' => $resource]) }}" class="inline-flex min-h-11 items-center rounded-xl px-3 text-sm font-medium text-slate-600 transition hover:bg-slate-100">Hapus</a>@endif
        </div>
    </form>
</div>

<div class="mt-5 grid gap-3 xl:hidden">
    @forelse($records as $record)
        @php($firstColumn = array_key_first($definition['columns']))
        @php($firstValue = data_get($record, $firstColumn))
        <article class="rounded-2xl border border-slate-200 bg-white p-4">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-medium text-slate-500">{{ $definition['columns'][$firstColumn] }}</p>
                    <a class="mt-1 block break-words font-semibold text-brand-800 hover:underline" href="{{ route('admin.master.show', ['resource' => $resource, 'record' => $record->id]) }}">{{ $firstValue instanceof \Illuminate\Support\Carbon ? $firstValue->format('d M Y') : \Illuminate\Support\Str::limit((string) $firstValue, 90) }}</a>
                </div>
                <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-medium {{ $record->is_active ? 'bg-success-soft text-success-text' : 'bg-slate-100 text-slate-600' }}">{{ $record->is_active ? 'Aktif' : 'Nonaktif' }}</span>
            </div>
            @if(count($definition['columns']) > 1)
                <dl class="mt-4 grid grid-cols-1 gap-3 border-t border-slate-100 pt-3 sm:grid-cols-2">
                    @foreach($definition['columns'] as $column => $label)
                        @continue($loop->first)
                        @php($value = data_get($record, $column))
                        <div class="min-w-0"><dt class="text-xs font-medium text-slate-500">{{ $label }}</dt><dd class="mt-1 break-words text-sm text-slate-800">{{ $value instanceof \Illuminate\Support\Carbon ? $value->format('d M Y') : \Illuminate\Support\Str::limit((string) $value, 90) }}</dd></div>
                    @endforeach
                </dl>
            @endif
            @can(str_replace('-', '_', $resource).'.manage')
                <div class="mt-4 flex flex-wrap gap-3 border-t border-slate-100 pt-3 text-sm font-medium">
                    <a href="{{ route('admin.master.edit', ['resource' => $resource, 'record' => $record->id]) }}" class="text-brand-800">Edit</a>
                    <form method="POST" action="{{ route('admin.master.status.update', ['resource' => $resource, 'record' => $record->id]) }}">@csrf @method('PATCH')<input type="hidden" name="is_active" value="{{ $record->is_active ? 0 : 1 }}"><button class="min-h-11 text-slate-700">{{ $record->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
                    <form method="POST" action="{{ route('admin.master.destroy', ['resource' => $resource, 'record' => $record->id]) }}" onsubmit="return confirm('Hapus data ini?')">@csrf @method('DELETE')<button class="min-h-11 text-danger-text">Hapus</button></form>
                </div>
            @endcan
        </article>
    @empty
        <div class="rounded-2xl border border-slate-200 bg-white px-4 py-10 text-center text-sm text-slate-500">
            @if($search !== '')
                <p>Tidak ada {{ strtolower($definition['label']) }} yang cocok dengan pencarian “{{ $search }}”.</p>
                <a href="{{ route('admin.master.index', ['resource' => $resource]) }}" class="mt-2 inline-flex min-h-11 items-center rounded-xl px-3 font-medium text-brand-800 underline">Hapus pencarian</a>
            @else
                <p>Belum ada {{ strtolower($definition['label']) }}.</p>
                @can(str_replace('-', '_', $resource).'.manage')<a href="{{ route('admin.master.create', ['resource' => $resource]) }}" class="mt-2 inline-flex min-h-11 items-center rounded-xl px-3 font-medium text-brand-800 underline">Tambah {{ strtolower($definition['label']) }}</a>@endcan
            @endif
        </div>
    @endforelse
</div>

<div role="region" aria-label="Daftar {{ strtolower($definition['label']) }}, tabel dapat digulir horizontal" tabindex="0" class="mt-5 hidden overflow-x-auto rounded-2xl border border-slate-200 bg-white xl:block">
    <table class="min-w-full text-left text-sm">
        <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr>@foreach($definition['columns'] as $label)<th class="px-4 py-3">{{ $label }}</th>@endforeach<th class="px-4 py-3">Status</th><th class="px-4 py-3"><span class="sr-only">Aksi</span></th></tr></thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($records as $record)
                <tr>
                    @foreach($definition['columns'] as $column => $label)
                        @php($value = data_get($record, $column))
                        <td class="max-w-xs px-4 py-4 {{ $loop->first ? 'font-medium' : '' }}">@if ($loop->first)<a class="text-brand-800 hover:underline" href="{{ route('admin.master.show', ['resource' => $resource, 'record' => $record->id]) }}">{{ $value instanceof \Illuminate\Support\Carbon ? $value->format('d M Y') : \Illuminate\Support\Str::limit((string) $value, 90) }}</a>@else{{ $value instanceof \Illuminate\Support\Carbon ? $value->format('d M Y') : \Illuminate\Support\Str::limit((string) $value, 90) }}@endif</td>
                    @endforeach
                    <td class="px-4 py-4"><span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $record->is_active ? 'bg-success-soft text-success-text' : 'bg-slate-100 text-slate-600' }}">{{ $record->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                    <td class="whitespace-nowrap px-4 py-4 text-right">
                        @can(str_replace('-', '_', $resource).'.manage')
                            <a href="{{ route('admin.master.edit', ['resource' => $resource, 'record' => $record->id]) }}" class="text-brand-800">Edit</a>
                            <form class="ml-3 inline" method="POST" action="{{ route('admin.master.status.update', ['resource' => $resource, 'record' => $record->id]) }}">@csrf @method('PATCH')<input type="hidden" name="is_active" value="{{ $record->is_active ? 0 : 1 }}"><button class="min-h-11 text-slate-600">{{ $record->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
                            <form class="ml-3 inline" method="POST" action="{{ route('admin.master.destroy', ['resource' => $resource, 'record' => $record->id]) }}" onsubmit="return confirm('Hapus data ini?')">@csrf @method('DELETE')<button class="min-h-11 text-danger-text">Hapus</button></form>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="{{ count($definition['columns']) + 2 }}" class="px-4 py-10 text-center text-slate-500">
                    @if($search !== '')
                        <p>Tidak ada {{ strtolower($definition['label']) }} yang cocok dengan pencarian “{{ $search }}”.</p>
                        <a href="{{ route('admin.master.index', ['resource' => $resource]) }}" class="mt-2 inline-flex min-h-11 items-center rounded-xl px-3 font-medium text-brand-800 underline">Hapus pencarian</a>
                    @else
                        <p>Belum ada {{ strtolower($definition['label']) }}.</p>
                        @can(str_replace('-', '_', $resource).'.manage')<a href="{{ route('admin.master.create', ['resource' => $resource]) }}" class="mt-2 inline-flex min-h-11 items-center rounded-xl px-3 font-medium text-brand-800 underline">Tambah {{ strtolower($definition['label']) }}</a>@endcan
                    @endif
                </td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-5">{{ $records->links() }}</div>
@endsection
