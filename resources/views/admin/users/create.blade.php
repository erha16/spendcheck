@extends('layouts.app')
@section('title', 'Tambah pengguna')
@section('breadcrumb', 'Pengguna / Tambah')
@section('content')
<h1 class="text-3xl font-semibold">Tambah pengguna</h1><form method="POST" action="{{ route('admin.users.store') }}" data-password-feedback class="mt-6 max-w-3xl space-y-5 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">@csrf
@include('admin.users.form', ['user' => new App\Models\User])
<div>
    <label for="user-password" class="mb-1 block text-sm font-medium">Kata sandi awal (min. 12 karakter)</label>
    <div class="relative">
        <input id="user-password" name="password" type="password" required minlength="12" autocomplete="new-password" aria-describedby="user-password-length-help{{ $errors->has('password') ? ' user-password-error' : '' }}" @if($errors->has('password')) aria-invalid="true" @endif data-password-input class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 pr-12 text-sm text-slate-900 shadow-sm focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600">
        <button type="button" aria-controls="user-password" aria-label="Tampilkan kata sandi awal" aria-pressed="false" data-password-visibility-toggle data-password-label="kata sandi awal" class="min-h-11 absolute inset-y-0 right-0 inline-flex w-11 items-center justify-center rounded-r-xl text-slate-500 transition hover:text-brand-800 focus-visible:outline-offset-[-3px]"><x-app-icon name="eye" class="size-5" data-password-show-icon /><x-app-icon name="eye-off" class="size-5" data-password-hide-icon hidden /></button>
    </div>
    <p id="user-password-length-help" data-password-length-message class="mt-1 text-xs text-slate-500" aria-live="polite">Minimal 12 karakter.</p>
    @error('password')<p id="user-password-error" role="alert" class="mt-1 text-sm text-danger-text">{{ $message }}</p>@enderror
</div>
<div>
    <label for="user-password-confirmation" class="mb-1 block text-sm font-medium">Konfirmasi kata sandi</label>
    <div class="relative">
        <input id="user-password-confirmation" name="password_confirmation" type="password" required minlength="12" autocomplete="new-password" aria-describedby="user-password-match-help{{ $errors->has('password') ? ' user-password-error' : '' }}" @if($errors->has('password')) aria-invalid="true" @endif data-password-confirmation class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 pr-12 text-sm text-slate-900 shadow-sm focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600">
        <button type="button" aria-controls="user-password-confirmation" aria-label="Tampilkan konfirmasi kata sandi" aria-pressed="false" data-password-visibility-toggle data-password-label="konfirmasi kata sandi" class="min-h-11 absolute inset-y-0 right-0 inline-flex w-11 items-center justify-center rounded-r-xl text-slate-500 transition hover:text-brand-800 focus-visible:outline-offset-[-3px]"><x-app-icon name="eye" class="size-5" data-password-show-icon /><x-app-icon name="eye-off" class="size-5" data-password-hide-icon hidden /></button>
    </div>
    <p id="user-password-match-help" data-password-match-message class="mt-1 text-xs text-slate-500" aria-live="polite">Masukkan ulang kata sandi untuk memastikan.</p>
</div>
@include('admin.users.role-fields')
<div class="flex flex-wrap gap-3 border-t border-slate-100 pt-4"><button type="submit" class="app-quick-action">Simpan pengguna</button><a href="{{ route('admin.users.index') }}" class="inline-flex min-h-11 items-center rounded-xl border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</a></div></form>
@endsection
