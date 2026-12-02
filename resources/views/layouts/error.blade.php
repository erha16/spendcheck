<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') · SpendCheck</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-canvas px-4 py-8 text-text-primary antialiased sm:px-6 sm:py-12">
    <main class="mx-auto flex min-h-[calc(100dvh-4rem)] w-full max-w-3xl flex-col justify-center">
        <a href="{{ route('home') }}" class="mb-6 inline-flex w-fit items-center gap-2 text-sm font-semibold text-brand-primary">
            <span class="flex size-9 items-center justify-center rounded-xl bg-brand-primary text-text-inverse"><x-app-icon name="wallet" class="size-5" /></span>
            SpendCheck
        </a>
        <section aria-labelledby="error-title" class="rounded-2xl border border-border-subtle bg-surface p-6 shadow-sm sm:p-10">
            <p class="inline-flex min-h-8 items-center rounded-full bg-surface-sunken px-3 text-xs font-semibold tracking-wide text-text-secondary">@yield('code')</p>
            <h1 id="error-title" class="mt-4 text-2xl font-semibold tracking-tight text-text-primary sm:text-3xl">@yield('heading')</h1>
            <p class="mt-3 max-w-xl text-sm leading-6 text-text-secondary sm:text-base">@yield('message')</p>
            <div class="mt-7 flex flex-col gap-3 sm:flex-row">
                <a href="@yield('action-url')" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-brand-primary px-5 text-sm font-semibold text-text-inverse transition hover:bg-brand-strong focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring">@yield('action-label')</a>
                <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-border-control bg-surface px-5 text-sm font-semibold text-text-primary transition hover:bg-surface-sunken focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring">Ke halaman utama</a>
            </div>
        </section>
        <p class="mt-5 text-center text-xs text-text-muted">SpendCheck · Keuangan operasional</p>
    </main>
</body>
</html>
