<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · SpendCheck</title>@vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-canvas text-text-primary antialiased">
    <main class="grid min-h-screen grid-cols-1 lg:grid-cols-2">
        <section class="hidden min-w-0 bg-brand-900 p-12 text-white lg:flex lg:flex-col lg:justify-between">
            <a href="{{ route('home') }}" class="text-2xl font-bold tracking-tight">SpendCheck</a>
            <div class="max-w-lg"><p class="text-sm font-semibold uppercase tracking-[0.2em] text-brand-200">Kontrol operasional</p><h1 class="mt-5 text-5xl font-semibold leading-tight">Kelola pengeluaran dengan lebih tertib.</h1><p class="mt-5 text-lg text-brand-100/80">Satu ruang kerja untuk tim, unit, dan proses persetujuan Anda.</p></div>
            <p class="text-sm text-brand-100/60">Akses aman untuk pengguna terdaftar.</p>
        </section>
        <section class="flex min-w-0 items-center justify-center px-5 py-12">
            <div class="min-w-0 w-full max-w-md rounded-2xl border border-border-subtle bg-surface p-7 shadow-sm sm:p-10">
                <div class="mb-8 lg:hidden"><p class="text-xl font-bold text-brand-primary">SpendCheck</p></div>
                <p class="text-sm font-semibold text-brand-primary">SELAMAT DATANG</p><h2 class="mt-2 text-3xl font-semibold tracking-tight">Masuk ke akun</h2><p class="mt-2 text-sm text-text-secondary">Gunakan email dan kata sandi yang terdaftar.</p>
                @if ($errors->any())<div role="alert" class="mt-6 rounded-lg bg-danger-soft px-4 py-3 text-sm text-danger-text">{{ $errors->first() }}</div>@endif
                <form method="POST" action="{{ route('login') }}" class="mt-7 space-y-5">
                    @csrf
                    <div><label for="email" class="mb-2 block text-sm font-medium">Email</label><input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="username" autofocus @if($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif class="min-h-11 w-full rounded-control border border-border-control bg-surface px-3.5 py-3 text-sm text-text-primary outline-none transition focus:border-brand-primary focus:ring-2 focus:ring-brand-primary/15">@error('email')<p id="email-error" role="alert" class="mt-2 text-sm text-danger-text">{{ $message }}</p>@enderror</div>
                    <div><label for="password" class="mb-2 block text-sm font-medium">Kata sandi</label><div class="relative"><input id="password" name="password" type="password" required autocomplete="current-password" @if($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @endif class="min-h-11 w-full rounded-control border border-border-control bg-surface px-3.5 py-3 pr-12 text-sm text-text-primary outline-none transition focus:border-brand-primary focus:ring-2 focus:ring-brand-primary/15"><button type="button" aria-controls="password" aria-label="Tampilkan kata sandi" aria-pressed="false" data-password-visibility-toggle data-password-label="kata sandi" class="min-h-11 absolute inset-y-0 right-0 inline-flex w-11 items-center justify-center rounded-r-control text-text-muted transition hover:text-brand-primary focus-visible:outline-offset-[-3px]"><x-app-icon name="eye" class="size-5" data-password-show-icon /><x-app-icon name="eye-off" class="size-5" data-password-hide-icon hidden /></button></div>@error('password')<p id="password-error" role="alert" class="mt-2 text-sm text-danger-text">{{ $message }}</p>@enderror</div>
                    <button class="min-h-11 w-full rounded-control bg-brand-primary px-4 py-3 font-semibold text-text-inverse transition hover:bg-brand-strong focus:outline-none focus:ring-2 focus:ring-focus-ring focus:ring-offset-2">Masuk</button>
                </form>
                <p class="mt-7 text-center text-xs leading-5 text-text-muted">Jika memerlukan akses, hubungi administrator sistem.</p>
            </div>
        </section>
    </main>
</body>
</html>
