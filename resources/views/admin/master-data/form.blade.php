@extends('layouts.app')
@section('title', ($record->exists ? 'Edit ' : 'Tambah ').$definition['label'])
@section('breadcrumb', 'Master data / '.$definition['label'].' / '.($record->exists ? 'Edit' : 'Tambah'))
@section('content')
<h1 class="text-3xl font-semibold">{{ $record->exists ? 'Edit ' : 'Tambah ' }}{{ strtolower($definition['label']) }}</h1>
<form method="POST" action="{{ $record->exists ? route('admin.master.update', ['resource' => $resource, 'record' => $record->id]) : route('admin.master.store', ['resource' => $resource]) }}" class="mt-6 max-w-2xl space-y-5 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
    @csrf
    @if ($record->exists)@method('PUT')@endif
    @php($controlClasses = 'mt-1 min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600')
    @foreach($definition['fields'] as $name => $field)
        @php($fieldClasses = $controlClasses.($errors->has($name) ? ' border-danger focus:border-danger focus:ring-danger' : ''))
        @if ($field['type'] === 'date')
            @php($value = $record->getAttribute($name))
            <x-date-picker :id="$name" :name="$name" :value="old($name, $value?->format('Y-m-d'))" :label="$field['label']" :required="in_array('required', $field['rules'], true)" />
        @else
        <div>
            <label for="{{ $name }}" class="mb-1 block text-sm font-medium">{{ $field['label'] }}</label>
            @if ($field['type'] === 'textarea')
                <textarea id="{{ $name }}" name="{{ $name }}" rows="3" @if($errors->has($name)) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif class="{{ $fieldClasses }}">{{ old($name, $record->getAttribute($name)) }}</textarea>
            @elseif ($field['type'] === 'select')
                <select id="{{ $name }}" name="{{ $name }}" required @if($errors->has($name)) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif class="{{ $fieldClasses }}"><option value="">Pilih {{ strtolower($field['label']) }}</option>@foreach($field['options'] as $value => $label)<option value="{{ $value }}" @selected(old($name, $record->getAttribute($name)) === $value)>{{ $label }}</option>@endforeach</select>
            @elseif ($field['type'] === 'category')
                <select id="{{ $name }}" name="{{ $name }}" required @if($errors->has($name)) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif class="{{ $fieldClasses }}"><option value="">Pilih kategori</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected((string) old($name, $record->getAttribute($name)) === (string) $category->id)>{{ $category->name }}</option>@endforeach</select>
            @else
                @php($value = $record->getAttribute($name))
                <input id="{{ $name }}" type="{{ $field['type'] }}" name="{{ $name }}" value="{{ old($name, $value) }}" @required(in_array('required', $field['rules'], true)) @if($errors->has($name)) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif class="{{ $fieldClasses }}">
            @endif
            @error($name)<p id="{{ $name }}-error" role="alert" class="mt-1 text-sm text-danger-text">{{ $message }}</p>@enderror
        </div>
        @endif
    @endforeach
    <div class="flex flex-wrap gap-3 border-t border-slate-100 pt-4"><button type="submit" class="app-quick-action">{{ $record->exists ? 'Simpan perubahan' : 'Simpan' }}</button><a href="{{ route('admin.master.index', ['resource' => $resource]) }}" class="inline-flex min-h-11 items-center rounded-xl border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</a></div>
</form>
@endsection
