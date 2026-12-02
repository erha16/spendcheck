@php($controlClasses = 'min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600')

<div>
    <label for="department-code" class="mb-1 block text-sm font-medium">Kode</label>
    <input id="department-code" name="code" value="{{ old('code', $department->code) }}" required @if($errors->has('code')) aria-invalid="true" aria-describedby="department-code-error" @endif class="{{ $controlClasses }} {{ $errors->has('code') ? 'border-danger focus:border-danger focus:ring-danger' : '' }}">
    @error('code')<p id="department-code-error" role="alert" class="mt-1 text-sm text-danger-text">{{ $message }}</p>@enderror
</div>
<div>
    <label for="department-name" class="mb-1 block text-sm font-medium">Nama unit</label>
    <input id="department-name" name="name" value="{{ old('name', $department->name) }}" required @if($errors->has('name')) aria-invalid="true" aria-describedby="department-name-error" @endif class="{{ $controlClasses }} {{ $errors->has('name') ? 'border-danger focus:border-danger focus:ring-danger' : '' }}">
    @error('name')<p id="department-name-error" role="alert" class="mt-1 text-sm text-danger-text">{{ $message }}</p>@enderror
</div>
<div>
    <label for="department-description" class="mb-1 block text-sm font-medium">Deskripsi</label>
    <textarea id="department-description" name="description" rows="3" @if($errors->has('description')) aria-invalid="true" aria-describedby="department-description-error" @endif class="{{ $controlClasses }} {{ $errors->has('description') ? 'border-danger focus:border-danger focus:ring-danger' : '' }}">{{ old('description', $department->description) }}</textarea>
    @error('description')<p id="department-description-error" role="alert" class="mt-1 text-sm text-danger-text">{{ $message }}</p>@enderror
</div>
