@extends('layouts.app')
@section('title', 'Detail pengguna')
@section('breadcrumb', 'Pengguna / Detail')
@section('content')
<div class="flex flex-wrap items-center justify-between gap-4"><div class="min-w-0"><h1 class="break-words text-3xl font-semibold">{{ $user->name }}</h1><p class="mt-2 break-all text-slate-600">{{ $user->email }}</p></div>@can('users.update')<a href="{{ route('admin.users.edit', $user) }}" class="inline-flex min-h-11 items-center rounded-xl border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 hover:bg-slate-50">Edit</a>@endcan</div>
<div class="mt-6 grid grid-cols-1 gap-5 lg:grid-cols-2"><section class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6"><h2 class="font-semibold">Profil dan akses</h2><dl class="mt-4 space-y-3 text-sm"><div><dt class="text-slate-500">Nomor pegawai</dt><dd>{{ $user->employee_number ?: '—' }}</dd></div><div><dt class="text-slate-500">Telepon</dt><dd>{{ $user->phone ?: '—' }}</dd></div><div><dt class="text-slate-500">Unit kerja</dt><dd>{{ $user->department?->name ?: '—' }}</dd></div><div><dt class="text-slate-500">Role</dt><dd>{{ $user->roles->pluck('display_name')->join(', ') ?: '—' }}</dd></div><div><dt class="text-slate-500">Status</dt><dd>{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</dd></div></dl></section>
<section class="space-y-5">@can('roles.assign')<form method="POST" action="{{ route('admin.users.roles.update', $user) }}" class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">@csrf @method('PATCH')<h2 class="font-semibold">Atur role</h2><div class="mt-4">@include('admin.users.role-fields')</div><button class="app-quick-action mt-4">Simpan role</button></form>@endcan
@can('users.deactivate')@if(!auth()->user()->is($user))<form method="POST" action="{{ route('admin.users.status.update', $user) }}" class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">@csrf @method('PATCH')<input type="hidden" name="is_active" value="{{ $user->is_active ? 0 : 1 }}"><button class="min-h-11 rounded-xl px-4 text-sm font-semibold {{ $user->is_active ? 'border border-danger-border text-danger-text hover:bg-danger-soft' : 'bg-brand-800 text-white hover:bg-brand-900' }}">{{ $user->is_active ? 'Nonaktifkan akun' : 'Aktifkan akun' }}</button></form>@endif @endcan
@can('users.reset_password')
<form method="POST" action="{{ route('admin.users.password.update', $user) }}" data-password-feedback class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
    @csrf @method('PUT')
    <h2 class="font-semibold">Reset kata sandi</h2>
    <div class="mt-3 grid gap-3">
        <div>
            <label for="reset-user-password" class="mb-1 block text-sm font-medium">Kata sandi baru</label>
            <div class="relative">
                <input id="reset-user-password" name="password" type="password" required minlength="12" autocomplete="new-password" aria-describedby="reset-user-password-length-help{{ $errors->has('password') ? ' reset-user-password-error' : '' }}" @if($errors->has('password')) aria-invalid="true" @endif data-password-input placeholder="Kata sandi baru" class="min-h-11 w-full rounded-xl border {{ $errors->has('password') ? 'border-danger focus:border-danger focus:ring-danger' : 'border-slate-300' }} bg-white px-3.5 py-2.5 pr-12 text-sm text-slate-900 shadow-sm focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600">
                <button type="button" aria-controls="reset-user-password" aria-label="Tampilkan kata sandi baru" aria-pressed="false" data-password-visibility-toggle data-password-label="kata sandi baru" class="min-h-11 absolute inset-y-0 right-0 inline-flex w-11 items-center justify-center rounded-r-xl text-slate-500 transition hover:text-brand-800 focus-visible:outline-offset-[-3px]"><x-app-icon name="eye" class="size-5" data-password-show-icon /><x-app-icon name="eye-off" class="size-5" data-password-hide-icon hidden /></button>
            </div>
            <p id="reset-user-password-length-help" data-password-length-message class="mt-1 text-xs text-slate-500" aria-live="polite">Minimal 12 karakter.</p>
            @error('password')<p id="reset-user-password-error" role="alert" class="mt-1 text-sm text-danger-text">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="reset-user-password-confirmation" class="mb-1 block text-sm font-medium">Konfirmasi kata sandi baru</label>
            <div class="relative">
                <input id="reset-user-password-confirmation" name="password_confirmation" type="password" required minlength="12" autocomplete="new-password" aria-describedby="reset-user-password-match-help{{ $errors->has('password') ? ' reset-user-password-error' : '' }}" @if($errors->has('password')) aria-invalid="true" @endif data-password-confirmation placeholder="Ulangi kata sandi baru" class="min-h-11 w-full rounded-xl border {{ $errors->has('password') ? 'border-danger focus:border-danger focus:ring-danger' : 'border-slate-300' }} bg-white px-3.5 py-2.5 pr-12 text-sm text-slate-900 shadow-sm focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600">
                <button type="button" aria-controls="reset-user-password-confirmation" aria-label="Tampilkan konfirmasi kata sandi baru" aria-pressed="false" data-password-visibility-toggle data-password-label="konfirmasi kata sandi baru" class="min-h-11 absolute inset-y-0 right-0 inline-flex w-11 items-center justify-center rounded-r-xl text-slate-500 transition hover:text-brand-800 focus-visible:outline-offset-[-3px]"><x-app-icon name="eye" class="size-5" data-password-show-icon /><x-app-icon name="eye-off" class="size-5" data-password-hide-icon hidden /></button>
            </div>
            <p id="reset-user-password-match-help" data-password-match-message class="mt-1 text-xs text-slate-500" aria-live="polite">Masukkan ulang kata sandi untuk memastikan.</p>
        </div>
    </div>
    <button class="app-quick-action mt-4">Reset kata sandi</button>
</form>
@endcan</section></div>
@endsection
