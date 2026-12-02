<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f6f8f6">
    <title>Design system SpendCheck · Showcase</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-brand-canvas font-sans text-slate-900 antialiased">
    <main class="mx-auto w-full max-w-app space-y-8 px-4 py-6 sm:px-6 sm:py-8 lg:px-9">
        <header class="flex flex-wrap items-start justify-between gap-4">
            <div class="max-w-3xl">
                <p class="text-sm font-semibold text-brand-800">SPENDCHECK · LOCAL SHOWCASE</p>
                <h1 class="mt-2 text-3xl font-semibold tracking-tight text-slate-950 sm:text-4xl">Design system</h1>
                <p class="mt-3 text-sm leading-6 text-slate-600 sm:text-base">Moodboard dan contoh komponen yang dirangkai dari CSS, Blade, ikon, dan interaksi yang sudah dipakai SpendCheck.</p>
            </div>
            <span class="rounded-full bg-warning-soft px-3 py-1.5 text-xs font-semibold text-warning-text">Standar belum diterapkan massal</span>
        </header>

        <nav aria-label="Daftar bagian showcase" class="sticky top-2 z-20 flex gap-2 overflow-x-auto rounded-2xl border border-slate-200 bg-white/95 p-2 shadow-sm backdrop-blur">
            <a href="#visual-foundation" class="shrink-0 rounded-xl px-3 py-2 text-sm font-medium text-slate-700 hover:bg-brand-50">Warna & tipografi</a>
            <a href="#ui-components" class="shrink-0 rounded-xl px-3 py-2 text-sm font-medium text-slate-700 hover:bg-brand-50">Komponen</a>
            <a href="#admin-patterns" class="shrink-0 rounded-xl px-3 py-2 text-sm font-medium text-slate-700 hover:bg-brand-50">Keuangan Sarpras</a>
            <a href="#balance-responsive" class="shrink-0 rounded-xl px-3 py-2 text-sm font-medium text-slate-700 hover:bg-brand-50">Moodboard mobile &amp; tablet</a>
            <a href="#responsive-title" class="shrink-0 rounded-xl px-3 py-2 text-sm font-medium text-slate-700 hover:bg-brand-50">Layout</a>
        </nav>

        <section id="visual-foundation" aria-labelledby="identity-title" class="grid grid-cols-1 gap-5 lg:grid-cols-[1.3fr_1fr]">
            <div class="rounded-3xl bg-brand-900 p-6 text-white sm:p-8">
                <p class="text-xs font-semibold uppercase tracking-[0.14em] text-brand-100">Simple but Powerful</p>
                <h2 id="identity-title" class="mt-3 max-w-xl text-2xl font-semibold tracking-tight sm:text-3xl">Jelas untuk kerja harian. Tetap teliti untuk keputusan keuangan.</h2>
                <p class="mt-3 max-w-xl text-sm leading-6 text-brand-100">Kanvas lembut, permukaan putih, hijau fungsional, angka mudah dipindai, dan detail yang dibuka saat dibutuhkan.</p>
                <div class="mt-6 flex flex-wrap gap-2">
                    <button class="min-h-11 rounded-xl bg-white px-4 text-sm font-semibold text-brand-900">Aksi utama</button>
                    <button class="min-h-11 rounded-xl border border-white/30 px-4 text-sm font-semibold text-white">Aksi sekunder</button>
                </div>
            </div>
            <div class="rounded-3xl border border-border-subtle bg-surface p-5 sm:p-6">
                <h2 class="text-lg font-semibold">Arah visual</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex gap-3"><dt class="w-28 shrink-0 text-slate-500">Kepribadian</dt><dd class="font-medium">Tenang, tepercaya, praktis</dd></div>
                    <div class="flex gap-3"><dt class="w-28 shrink-0 text-slate-500">Tipografi</dt><dd class="font-medium">Instrument Sans, angka tabular</dd></div>
                    <div class="flex gap-3"><dt class="w-28 shrink-0 text-slate-500">Bentuk</dt><dd class="font-medium">Sudut halus, elevasi rendah</dd></div>
                    <div class="flex gap-3"><dt class="w-28 shrink-0 text-slate-500">Interaksi</dt><dd class="font-medium">Ringkas, bertahap, bisa diakses</dd></div>
                </dl>
            </div>
        </section>

        <section aria-labelledby="palette-title" class="rounded-3xl border border-border-subtle bg-surface p-5 sm:p-6">
            <div class="flex flex-wrap items-end justify-between gap-3"><div><h2 id="palette-title" class="text-lg font-semibold">Palet warna</h2><p class="mt-1 text-sm text-slate-500">Warna yang telah dipakai pada aplikasi; status selalu disertai label teks.</p></div><span class="text-xs text-slate-500">Token lengkap: DESIGN_TOKENS.md</span></div>
            <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-8">
                <div><div class="h-14 rounded-xl bg-brand-900"></div><p class="mt-2 text-xs font-semibold">Brand 900</p><p class="text-xs text-slate-500">#15472C</p></div>
                <div><div class="h-14 rounded-xl bg-brand-800"></div><p class="mt-2 text-xs font-semibold">Brand 800</p><p class="text-xs text-slate-500">#195633</p></div>
                <div><div class="h-14 rounded-xl bg-brand-600"></div><p class="mt-2 text-xs font-semibold">Brand 600</p><p class="text-xs text-slate-500">#25834B</p></div>
                <div><div class="h-14 rounded-xl border border-slate-200 bg-brand-canvas"></div><p class="mt-2 text-xs font-semibold">Canvas</p><p class="text-xs text-slate-500">#F6F8F6</p></div>
                <div><div class="h-14 rounded-xl bg-slate-900"></div><p class="mt-2 text-xs font-semibold">Teks utama</p><p class="text-xs text-slate-500">Slate 900</p></div>
                <div><div class="h-14 rounded-xl border border-slate-200 bg-slate-100"></div><p class="mt-2 text-xs font-semibold">Netral</p><p class="text-xs text-slate-500">Slate 100–300</p></div>
                <div><div class="h-14 rounded-xl bg-warning-soft ring-1 ring-warning-border-subtle"></div><p class="mt-2 text-xs font-semibold">Perhatian</p><p class="text-xs text-slate-500">Amber</p></div>
                <div><div class="h-14 rounded-xl bg-danger-soft ring-1 ring-danger-border-subtle"></div><p class="mt-2 text-xs font-semibold">Kesalahan</p><p class="text-xs text-slate-500">Rose</p></div>
            </div>
            <div class="mt-5 flex flex-wrap gap-2 text-xs font-medium">
                <span class="rounded-full bg-success-soft px-3 py-1.5 text-success-text">Berhasil · Aktif</span>
                <span class="rounded-full bg-info-soft px-3 py-1.5 text-info-text">Informasi · Transfer</span>
                <span class="rounded-full bg-warning-soft px-3 py-1.5 text-warning-text">Perlu tindakan · Diajukan</span>
                <span class="rounded-full bg-danger-soft px-3 py-1.5 text-danger-text">Gagal · Ditolak</span>
                <span class="rounded-full bg-slate-100 px-3 py-1.5 text-slate-700">Netral · Draft</span>
            </div>
        </section>

        <section aria-labelledby="type-icon-title" class="grid grid-cols-1 gap-5 lg:grid-cols-2">
            <div class="rounded-3xl border border-border-subtle bg-surface p-5 sm:p-6">
                <h2 id="type-icon-title" class="text-lg font-semibold">Tipografi dan hierarki</h2>
                <p class="mt-1 text-sm text-slate-500">Font aktual: Instrument Sans dengan fallback sistem.</p>
                <div class="mt-5 space-y-4 border-t border-slate-100 pt-4">
                    <p class="text-3xl font-semibold tracking-tight text-slate-950">Judul halaman</p>
                    <p class="text-lg font-semibold text-slate-900">Judul bagian</p>
                    <p class="text-sm leading-6 text-slate-700">Teks isi untuk penjelasan, konteks, dan informasi yang perlu dibaca nyaman.</p>
                    <p class="text-xs leading-5 text-slate-500">Metadata sekunder · tanggal · pelaku · konteks</p>
                    <p class="text-2xl font-semibold tabular-nums text-slate-950">Rp 23.800.000</p>
                </div>
            </div>
            <div class="rounded-3xl border border-border-subtle bg-surface p-5 sm:p-6">
                <h2 id="icons-title" class="text-lg font-semibold">Ikonografi</h2>
                <p class="mt-1 text-sm text-slate-500">Inline SVG dari komponen <code class="rounded bg-slate-100 px-1">x-app-icon</code>.</p>
                <div class="mt-5 grid grid-cols-4 gap-3 sm:grid-cols-6">
                    @foreach(['home', 'wallet', 'bank', 'cash', 'receipt', 'clipboard', 'briefcase', 'chart', 'users', 'building', 'history', 'settings'] as $icon)
                        <div class="flex min-h-16 flex-col items-center justify-center gap-2 rounded-xl bg-slate-50 text-brand-800"><x-app-icon :name="$icon" class="size-5" /><span class="text-[0.65rem] text-slate-500">{{ $icon }}</span></div>
                    @endforeach
                </div>
            </div>
        </section>

        <section id="ui-components" aria-labelledby="cards-title" class="grid grid-cols-1 gap-5 lg:grid-cols-[1.2fr_1fr]">
            <div class="space-y-4">
                <div class="flex items-end justify-between gap-3"><div><h2 id="cards-title" class="text-lg font-semibold">Moodboard balance card Keuangan Sarpras</h2><p class="mt-1 text-sm text-slate-500">Referensi visual dari kartu saldo dashboard pada desktop dan mobile.</p></div></div>
                <x-summary-hero aria-label="Moodboard saldo dan arus kas Keuangan Sarpras" class="bg-brand-900 shadow-sm">
                        <div class="grid grid-cols-1 gap-3 xl:grid-cols-[minmax(0,1.2fr)_minmax(0,0.8fr)] xl:items-end xl:gap-8">
                            <div class="min-w-0"><p class="text-sm font-medium text-brand-100">Saldo saat ini</p><p class="mt-2 break-words text-2xl font-semibold tracking-tight tabular-nums sm:mt-3 sm:text-4xl">Rp 23.800.000</p><p class="mt-1 truncate text-xs text-brand-100 sm:mt-2">Seluruh akun kas</p></div>
                            <div class="grid grid-cols-2 gap-2.5 sm:gap-3"><div class="rounded-2xl border border-white/10 bg-white/10 px-3 py-2 xl:px-4 xl:py-3"><p class="text-xs text-brand-100">Kas masuk</p><p class="mt-1 whitespace-nowrap text-xs font-semibold tabular-nums min-[375px]:text-sm xl:text-lg">+Rp 25.000.000</p></div><div class="rounded-2xl border border-white/10 bg-white/10 px-3 py-2 xl:px-4 xl:py-3"><p class="text-xs text-brand-100">Kas keluar</p><p class="mt-1 whitespace-nowrap text-xs font-semibold tabular-nums min-[375px]:text-sm xl:text-lg">−Rp 1.200.000</p></div></div>
                        </div>
                        <details class="group mt-3 border-t border-white/15 pt-2 sm:mt-4 sm:pt-3"><summary class="inline-flex min-h-11 cursor-pointer list-none items-center gap-2 text-xs font-medium text-brand-100 [&::-webkit-details-marker]:hidden">Lihat rincian periode dan ledger <x-app-icon name="chevron" class="size-4 transition-transform group-open:rotate-180" /></summary><div class="mt-3 grid grid-cols-1 gap-3 text-xs text-brand-100 sm:grid-cols-2"><p>Periode 01 Nov sampai 30 Nov 2026.</p><p>Transfer internal termasuk dalam mutasi kas, tetapi bukan pendapatan atau pengeluaran.</p></div></details>
                </x-summary-hero>
                @php($sampleAccount = \App\Models\CashAccount::make(['name' => 'Kas Operasional', 'type' => 'bank', 'is_active' => true]))
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <x-account-card :account="$sampleAccount" balance="Rp 18.500.000" href="#account-card" />
                    <x-account-card :account="\App\Models\CashAccount::make(['name' => 'Kas Kecil', 'type' => 'cash', 'is_active' => true])" balance="Rp 5.300.000" href="#account-card" />
                </div>
            </div>
            <div class="rounded-3xl border border-border-subtle bg-surface p-5 sm:p-6">
                <h2 class="text-lg font-semibold">Tombol dan icon button</h2>
                <div class="mt-5 flex flex-wrap items-center gap-3">
                    <button class="app-quick-action"><x-app-icon name="plus" class="size-4" />Simpan</button>
                    <button class="min-h-11 rounded-xl border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
                    <button class="min-h-11 rounded-xl px-4 text-sm font-semibold text-brand-800 hover:bg-brand-50">Tautan</button>
                    <button aria-label="Tambah item" class="flex size-11 items-center justify-center rounded-xl border border-slate-300 bg-white text-brand-800 hover:bg-brand-50"><x-app-icon name="plus" class="size-5" /></button>
                    <button aria-label="Tambah cepat" class="flex size-14 items-center justify-center rounded-full bg-brand-800 text-white shadow-lg shadow-brand-900/20"><x-app-icon name="plus" class="size-6" /></button>
                </div>
                <p class="mt-5 text-xs leading-5 text-slate-500">Target sentuh standar minimal 44 × 44 px. Icon button wajib punya nama aksesibel.</p>
            </div>
        </section>

        <section id="balance-responsive" aria-labelledby="balance-responsive-title" class="rounded-3xl border border-slate-200 bg-white p-5 sm:p-6">
            <div class="flex flex-wrap items-end justify-between gap-3"><div><p class="text-xs font-semibold uppercase tracking-[0.12em] text-brand-800">Responsive moodboard</p><h2 id="balance-responsive-title" class="mt-1 text-xl font-semibold">Keuangan Sarpras: mobile dan tablet</h2><p class="mt-1 text-sm text-slate-500">Susunan Beranda, tombol tambah cepat, dan menu bawah mengikuti shell aplikasi untuk role Keuangan Sarpras.</p></div><span class="rounded-full bg-brand-50 px-3 py-1.5 text-xs font-semibold text-brand-900">Contoh statis · data ilustrasi</span></div>
            <div class="mt-5 grid grid-cols-1 items-start gap-5 xl:grid-cols-[minmax(280px,390px)_minmax(0,1fr)]">
                <article class="mx-auto w-full max-w-[390px] rounded-[2rem] bg-slate-950 p-3 shadow-xl shadow-slate-950/10">
                    <div class="mb-3 flex items-center justify-between px-2 text-xs font-medium text-white"><span>Mobile · 390 px</span><span class="rounded-full bg-white/10 px-2 py-1">390 × 844</span></div>
                    <div class="relative overflow-hidden rounded-[1.45rem] bg-brand-canvas text-slate-900">
                        <header class="flex h-14 items-center gap-2.5 border-b border-slate-200 bg-white px-3"><span class="flex size-8 items-center justify-center rounded-xl bg-brand-800 text-white"><x-app-icon name="wallet" class="size-4" /></span><span class="min-w-0"><span class="block text-xs font-semibold">humay</span><span class="block text-[0.65rem] text-slate-500">Keuangan Sarpras</span></span></header>
                        <main class="max-h-[610px] space-y-3 overflow-y-auto p-3 pb-20">
                            <div class="flex items-center justify-between gap-2"><h3 class="text-lg font-semibold">Beranda</h3><button type="button" aria-label="Pilih periode" class="inline-flex min-h-11 max-w-[11rem] items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-2 py-1.5 text-[0.6rem] font-medium text-slate-700 shadow-sm"><x-app-icon name="sliders" class="size-3.5 shrink-0" /><span class="truncate">01 Nov – 30 Nov</span><x-app-icon name="chevron" class="size-3 shrink-0" /></button></div>
                            <x-summary-hero aria-label="Saldo dashboard pada mobile" class="bg-brand-900 shadow-sm">
    <p class="text-sm font-medium text-brand-100">Saldo saat ini</p>
    <p class="mt-2 break-words text-2xl font-semibold tracking-tight tabular-nums">Rp 23.800.000</p>
    <p class="mt-1 truncate text-xs text-brand-100">Seluruh akun kas</p>
    <div class="mt-3 grid grid-cols-2 gap-2.5">
        <div class="rounded-2xl border border-white/10 bg-white/10 px-3 py-2"><p class="text-xs text-brand-100">Kas masuk</p><p class="mt-1 whitespace-nowrap text-xs font-semibold tabular-nums min-[375px]:text-sm">+Rp 25.000.000</p></div>
        <div class="rounded-2xl border border-white/10 bg-white/10 px-3 py-2"><p class="text-xs text-brand-100">Kas keluar</p><p class="mt-1 whitespace-nowrap text-xs font-semibold tabular-nums min-[375px]:text-sm">−Rp 1.200.000</p></div>
    </div>
    <details class="group mt-3 border-t border-white/15 pt-2"><summary class="inline-flex min-h-11 cursor-pointer list-none items-center gap-2 text-xs font-medium text-brand-100 [&::-webkit-details-marker]:hidden">Lihat rincian periode dan ledger<x-app-icon name="chevron" class="size-4 transition-transform group-open:rotate-180" /></summary></details>
</x-summary-hero>
                            <section class="rounded-2xl border border-border-subtle bg-surface p-3"><div class="flex items-center gap-2"><h4 class="text-sm font-semibold">Kotak tugas</h4><span class="rounded-full bg-brand-50 px-2 py-0.5 text-[0.6rem] font-semibold text-brand-900">1</span></div><p class="mt-1 text-[0.65rem] text-slate-500">Pekerjaan yang perlu ditindaklanjuti.</p><div class="mt-2 flex items-center justify-between gap-2 border-t border-slate-100 pt-2"><span class="min-w-0"><span class="block truncate text-xs font-semibold">Periksa transaksi · Banner foto</span><span class="block text-[0.6rem] text-slate-500">EXP/202611/0004</span></span><span class="shrink-0 text-right"><span class="block text-xs font-semibold">Rp 200.000</span><span class="text-[0.6rem] text-slate-500">Diajukan</span></span></div></section>
                            <section><div class="mb-2 flex items-center justify-between"><h4 class="text-sm font-semibold">Akun kas</h4><span class="text-[0.65rem] font-semibold text-brand-800">Lihat arus kas</span></div><div class="grid grid-cols-2 gap-2"><div class="rounded-2xl border border-border-subtle bg-surface p-3"><p class="text-[0.6rem] text-slate-500">Rekening bank</p><p class="mt-2 truncate text-xs font-semibold">KB Bukopin Syariah</p><p class="mt-1 text-sm font-semibold tabular-nums">Rp 0</p></div><div class="rounded-2xl border border-border-subtle bg-surface p-3"><p class="text-[0.6rem] text-slate-500">Uang tunai</p><p class="mt-2 truncate text-xs font-semibold">Tunai</p><p class="mt-1 text-sm font-semibold tabular-nums">Rp 23.800.000</p></div></div></section>
                            <section class="rounded-2xl border border-border-subtle bg-surface p-3"><div class="flex items-center justify-between"><h4 class="text-sm font-semibold">Aktivitas terbaru</h4><span class="text-[0.65rem] font-semibold text-brand-800">Semua transaksi</span></div><div class="mt-2 space-y-2 border-t border-slate-100 pt-2"><div class="flex justify-between gap-2 text-[0.65rem]"><span class="truncate">Banner foto · EXP/202611/0004</span><span class="shrink-0 font-semibold text-danger-text">−Rp 200.000</span></div><div class="flex justify-between gap-2 text-[0.65rem]"><span class="truncate">Banner foto · EXP/202611/0003</span><span class="shrink-0 font-semibold text-danger-text">−Rp 450.000</span></div><div class="flex justify-between gap-2 text-[0.65rem]"><span class="truncate">Kasbon November · INC/202611/0001</span><span class="shrink-0 font-semibold text-success-text">+Rp 25.000.000</span></div></div></section>
                            <details class="group rounded-2xl border border-border-subtle bg-surface p-3"><summary class="flex cursor-pointer list-none items-center justify-between text-xs font-semibold [&::-webkit-details-marker]:hidden">Analitik periode<x-app-icon name="chevron" class="size-3 transition-transform group-open:rotate-180" /></summary><p class="mt-1 text-[0.65rem] text-slate-500">Lihat tren kas periode terpilih.</p></details>
                        </main>
                        <nav aria-label="Navigasi bawah Keuangan Sarpras pada mobile" class="absolute inset-x-0 bottom-0 z-20 border-t border-slate-200/90 bg-white/95 px-1 pt-1 backdrop-blur" style="padding-bottom: max(env(safe-area-inset-bottom), 0.35rem)">
    <div class="mx-auto grid max-w-lg grid-cols-[repeat(4,minmax(0,1fr))_2.75rem_minmax(0,1fr)] gap-1">
        <a href="#balance-responsive" aria-current="page" class="app-mobile-link"><x-app-icon name="home" class="size-5" /><span>Beranda</span></a>
        <a href="#balance-responsive" class="app-mobile-link"><x-app-icon name="clipboard" class="size-5" /><span>Pemeriksaan</span></a>
        <a href="#balance-responsive" class="app-mobile-link"><x-app-icon name="receipt" class="size-5" /><span>Transaksi</span></a>
        <a href="#balance-responsive" class="app-mobile-link"><x-app-icon name="briefcase" class="size-5" /><span>Bon</span></a>
        <details data-shell-menu data-mobile-quick-action class="group relative"><summary aria-label="Tambah baru" class="app-mobile-link list-none cursor-pointer [&::-webkit-details-marker]:hidden"><span class="flex size-9 items-center justify-center rounded-full bg-brand-800 text-white shadow-sm"><x-app-icon name="plus" class="size-5" /></span><span class="sr-only">Tambah</span></summary><div class="absolute bottom-full right-0 z-menu mb-2 max-h-[70vh] w-56 max-w-[calc(100vw-1rem)] overflow-y-auto rounded-2xl border border-slate-200 bg-white p-2 shadow-xl shadow-slate-950/10"><p class="px-3 pb-2 pt-1 text-xs font-medium text-slate-500">Buat yang baru</p><a href="#balance-responsive" class="app-quick-action-item"><x-app-icon name="receipt" class="size-[1.125rem] text-brand-700" /><span>Pengeluaran</span></a><a href="#balance-responsive" class="app-quick-action-item"><x-app-icon name="arrow-up-right" class="size-[1.125rem] text-brand-700" /><span>Pemasukan</span></a><a href="#balance-responsive" class="app-quick-action-item"><x-app-icon name="wallet" class="size-[1.125rem] text-brand-700" /><span>Transfer antar akun</span></a><a href="#balance-responsive" class="app-quick-action-item"><x-app-icon name="briefcase" class="size-[1.125rem] text-brand-700" /><span>Ajukan bon</span></a></div></details>
        <details data-shell-menu class="group relative"><summary class="app-mobile-link list-none cursor-pointer [&::-webkit-details-marker]:hidden"><x-app-icon name="more" class="size-5" /><span>Lainnya</span></summary><div class="absolute bottom-full right-0 mb-2 max-h-[70vh] w-72 max-w-[calc(100vw-1rem)] overflow-y-auto rounded-2xl border border-slate-200 bg-white p-2 shadow-xl shadow-slate-950/10"><div class="px-3 pb-2 pt-2"><p class="truncate text-xs font-semibold text-slate-800">humay</p><p class="mt-0.5 truncate text-[0.68rem] text-slate-500">Keuangan Sarpras</p></div><a href="#balance-responsive" class="app-nav-link"><x-app-icon name="wallet" class="size-[1.125rem]" />Arus kas</a><a href="#balance-responsive" class="app-nav-link"><x-app-icon name="chart" class="size-[1.125rem]" />Laporan</a><p class="px-3 pb-1 pt-4 text-[0.68rem] font-semibold uppercase tracking-[0.12em] text-slate-400">Data &amp; pengaturan</p><p class="px-3 pb-1 pt-2 text-[0.65rem] font-medium uppercase tracking-[0.1em] text-slate-400">Akses</p><a href="#balance-responsive" class="app-nav-link"><x-app-icon name="building" class="size-[1.125rem]" />Unit kerja</a><p class="px-3 pb-1 pt-3 text-[0.65rem] font-medium uppercase tracking-[0.1em] text-slate-400">Data master</p><a href="#balance-responsive" class="app-nav-link"><x-app-icon name="database" class="size-[1.125rem]" />Kategori</a><a href="#balance-responsive" class="app-nav-link"><x-app-icon name="database" class="size-[1.125rem]" />Subkategori</a><a href="#balance-responsive" class="app-nav-link"><x-app-icon name="database" class="size-[1.125rem]" />Kegiatan</a><a href="#balance-responsive" class="app-nav-link"><x-app-icon name="database" class="size-[1.125rem]" />Vendor</a><a href="#balance-responsive" class="app-nav-link"><x-app-icon name="database" class="size-[1.125rem]" />Akun kas</a><a href="#balance-responsive" class="app-nav-link"><x-app-icon name="database" class="size-[1.125rem]" />Sumber dana</a><a href="#balance-responsive" class="app-nav-link"><x-app-icon name="database" class="size-[1.125rem]" />Metode pembayaran</a></div></details>
    </div>
</nav>
                    </div>
                </article>

                <article class="w-full rounded-[2rem] bg-slate-950 p-3 shadow-xl shadow-slate-950/10">
                    <div class="mb-3 flex items-center justify-between px-2 text-xs font-medium text-white"><span>Tablet · 768 px</span><span class="rounded-full bg-white/10 px-2 py-1">768 × 1024</span></div>
                    <div class="relative mx-auto w-full max-w-[768px] overflow-hidden rounded-[1.45rem] bg-brand-canvas text-slate-900">
                        <header class="flex h-14 items-center justify-between border-b border-slate-200 bg-white px-5"><div class="flex items-center gap-2.5"><span class="flex size-8 items-center justify-center rounded-xl bg-brand-800 text-white"><x-app-icon name="wallet" class="size-4" /></span><span><span class="block text-xs font-semibold">humay</span><span class="block text-[0.65rem] text-slate-500">Keuangan Sarpras</span></span></div><div class="flex items-center gap-2"><button type="button" class="inline-flex min-h-11 items-center gap-1.5 rounded-xl bg-brand-800 px-3 text-xs font-semibold text-white"><x-app-icon name="plus" class="size-3.5" />Tambah</button><span class="px-2 text-xs text-slate-600">Keluar</span></div></header>
                        <main class="max-h-[590px] space-y-4 overflow-y-auto p-5 pb-20">
                            <div class="flex items-center justify-between gap-4"><div><h3 class="text-xl font-semibold">Beranda</h3><p class="mt-1 text-xs text-slate-500">Ringkasan kas dan pekerjaan terbaru</p></div><button type="button" aria-label="Pilih periode" class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-700 shadow-sm"><x-app-icon name="sliders" class="size-4" /><span>Periode 01 Nov – 30 Nov 2026</span><x-app-icon name="chevron" class="size-3.5" /></button></div>
                            <section class="relative isolate overflow-hidden rounded-3xl bg-gradient-to-br from-brand-900 via-brand-900 to-brand-950 p-5 text-white ring-1 ring-inset ring-white/10"><span aria-hidden="true" class="pointer-events-none absolute -right-20 -top-28 size-72 rounded-full border border-white/10 bg-white/[0.025]"></span><div class="relative z-10 grid grid-cols-[minmax(0,1.2fr)_minmax(0,0.8fr)] items-end gap-5"><div class="min-w-0"><div class="flex items-center gap-2"><span class="flex size-7 items-center justify-center rounded-lg border border-white/10 bg-white/[0.08] text-brand-100"><x-app-icon name="wallet" class="size-3.5" /></span><p class="text-xs font-medium text-brand-100">Saldo saat ini</p></div><p class="mt-2 text-3xl font-semibold tracking-tight tabular-nums">Rp 23.800.000</p><p class="mt-1 text-[0.65rem] text-brand-100">Seluruh akun kas</p></div><div class="grid grid-cols-2 gap-2"><div class="rounded-xl border border-white/10 bg-white/[0.08] px-3 py-2.5"><p class="text-[0.65rem] text-brand-100">Kas masuk</p><p class="mt-1 text-sm font-semibold tabular-nums">+Rp 25.000.000</p></div><div class="rounded-xl border border-white/10 bg-white/[0.08] px-3 py-2.5"><p class="text-[0.65rem] text-brand-100">Kas keluar</p><p class="mt-1 text-sm font-semibold tabular-nums">−Rp 1.200.000</p></div></div></div><details class="group relative z-10 mt-3 border-t border-white/15 pt-2"><summary class="inline-flex min-h-11 cursor-pointer list-none items-center gap-2 text-[0.65rem] font-medium text-brand-100 [&::-webkit-details-marker]:hidden">Lihat rincian periode dan ledger<x-app-icon name="chevron" class="size-3 transition-transform group-open:rotate-180" /></summary></details></section>
                            <section class="rounded-2xl border border-border-subtle bg-surface p-4"><div class="flex items-center gap-2"><h4 class="text-sm font-semibold">Kotak tugas</h4><span class="rounded-full bg-brand-50 px-2 py-0.5 text-[0.6rem] font-semibold text-brand-900">1</span></div><p class="mt-1 text-xs text-slate-500">Pekerjaan yang perlu ditindaklanjuti.</p><div class="mt-2 flex justify-between border-t border-slate-100 pt-2 text-xs"><span>Periksa transaksi · Banner foto</span><span class="font-semibold">Rp 200.000</span></div></section>
                            <section><div class="mb-2 flex items-center justify-between"><h4 class="text-sm font-semibold">Akun kas</h4><span class="text-xs font-semibold text-brand-800">Lihat arus kas</span></div><div class="grid grid-cols-2 gap-3"><div class="rounded-2xl border border-border-subtle bg-surface p-4"><p class="text-xs text-slate-500">Rekening bank</p><p class="mt-2 text-sm font-semibold">KB Bukopin Syariah</p><p class="mt-1 font-semibold tabular-nums">Rp 0</p></div><div class="rounded-2xl border border-border-subtle bg-surface p-4"><p class="text-xs text-slate-500">Uang tunai</p><p class="mt-2 text-sm font-semibold">Tunai</p><p class="mt-1 font-semibold tabular-nums">Rp 23.800.000</p></div></div></section>
                            <section class="rounded-2xl border border-border-subtle bg-surface p-4"><div class="flex items-center justify-between"><h4 class="text-sm font-semibold">Aktivitas terbaru</h4><span class="text-xs font-semibold text-brand-800">Semua transaksi</span></div><div class="mt-3 space-y-2 border-t border-slate-100 pt-3 text-xs"><p>Banner foto <span class="float-right font-semibold text-danger-text">−Rp 200.000</span></p><p>Banner foto <span class="float-right font-semibold text-danger-text">−Rp 450.000</span></p><p>Kasbon November <span class="float-right font-semibold text-success-text">+Rp 25.000.000</span></p></div></section>
                            <details class="group rounded-2xl border border-border-subtle bg-surface p-4"><summary class="flex cursor-pointer list-none items-center justify-between text-sm font-semibold [&::-webkit-details-marker]:hidden">Lihat tren<x-app-icon name="chevron" class="size-4 transition-transform group-open:rotate-180" /></summary><p class="mt-1 text-xs text-slate-500">Analitik ringkas untuk periode yang dipilih.</p></details>
                        </main>
                        <nav aria-label="Navigasi bawah Keuangan Sarpras pada tablet" class="absolute inset-x-0 bottom-0 z-20 border-t border-slate-200/90 bg-white/95 px-2 pt-1 backdrop-blur" style="padding-bottom: max(env(safe-area-inset-bottom), 0.35rem)">
                            <div class="mx-auto grid max-w-lg grid-cols-5 gap-1"><a href="#balance-responsive" aria-current="page" class="app-mobile-link"><x-app-icon name="home" class="size-5" /><span>Beranda</span></a><a href="#balance-responsive" class="app-mobile-link"><x-app-icon name="clipboard" class="size-5" /><span>Pemeriksaan</span></a><a href="#balance-responsive" class="app-mobile-link"><x-app-icon name="receipt" class="size-5" /><span>Transaksi</span></a><a href="#balance-responsive" class="app-mobile-link"><x-app-icon name="briefcase" class="size-5" /><span>Bon</span></a><details data-shell-menu class="group relative"><summary class="app-mobile-link list-none cursor-pointer [&::-webkit-details-marker]:hidden"><x-app-icon name="more" class="size-5" /><span>Lainnya</span></summary><div class="absolute bottom-full right-0 mb-2 max-h-[70vh] w-72 max-w-[calc(100vw-1rem)] overflow-y-auto rounded-2xl border border-slate-200 bg-white p-2 shadow-xl shadow-slate-950/10"><div class="px-3 pb-2 pt-2"><p class="truncate text-xs font-semibold text-slate-800">humay</p><p class="mt-0.5 truncate text-[0.68rem] text-slate-500">Keuangan Sarpras</p></div><a href="#balance-responsive" class="app-nav-link"><x-app-icon name="wallet" class="size-[1.125rem]" />Arus kas</a><a href="#balance-responsive" class="app-nav-link"><x-app-icon name="chart" class="size-[1.125rem]" />Laporan</a><p class="px-3 pb-1 pt-4 text-[0.68rem] font-semibold uppercase tracking-[0.12em] text-slate-400">Data &amp; pengaturan</p><p class="px-3 pb-1 pt-2 text-[0.65rem] font-medium uppercase tracking-[0.1em] text-slate-400">Akses</p><a href="#balance-responsive" class="app-nav-link"><x-app-icon name="building" class="size-[1.125rem]" />Unit kerja</a><p class="px-3 pb-1 pt-3 text-[0.65rem] font-medium uppercase tracking-[0.1em] text-slate-400">Data master</p><a href="#balance-responsive" class="app-nav-link"><x-app-icon name="database" class="size-[1.125rem]" />Kategori</a><a href="#balance-responsive" class="app-nav-link"><x-app-icon name="database" class="size-[1.125rem]" />Subkategori</a><a href="#balance-responsive" class="app-nav-link"><x-app-icon name="database" class="size-[1.125rem]" />Kegiatan</a><a href="#balance-responsive" class="app-nav-link"><x-app-icon name="database" class="size-[1.125rem]" />Vendor</a><a href="#balance-responsive" class="app-nav-link"><x-app-icon name="database" class="size-[1.125rem]" />Akun kas</a><a href="#balance-responsive" class="app-nav-link"><x-app-icon name="database" class="size-[1.125rem]" />Sumber dana</a><a href="#balance-responsive" class="app-nav-link"><x-app-icon name="database" class="size-[1.125rem]" />Metode pembayaran</a></div></details></div>
                        </nav>
                    </div>
                </article>
            </div>
        </section>
        <section aria-labelledby="row-title" class="grid grid-cols-1 gap-5 lg:grid-cols-2">
            <div class="rounded-3xl border border-border-subtle bg-surface p-5 sm:p-6">
                <h2 id="row-title" class="text-lg font-semibold">Transaction row dan status</h2>
                <ol class="mt-3 divide-y divide-slate-100 rounded-2xl border border-border-subtle bg-surface px-3 sm:px-5">
                    <x-activity-feed-row href="#transaction-row" icon="receipt" icon-tone="bg-danger-soft text-danger-text" amount="−Rp 200.000" amount-tone="text-danger-text" status="Diajukan">
                        <x-slot:title>Perlengkapan rapat</x-slot:title><x-slot:meta>Pengeluaran · EXP/202611/0042 · Rina</x-slot:meta><x-slot:time>30 Nov, 09:15</x-slot:time>
                    </x-activity-feed-row>
                    <x-activity-feed-row href="#transaction-row" icon="arrow-up-right" icon-tone="bg-success-soft text-success-text" amount="+Rp 2.500.000" amount-tone="text-success-text" status="Tercatat">
                        <x-slot:title>Dana kegiatan</x-slot:title><x-slot:meta>Pemasukan · INC/202611/0017 · Budi</x-slot:meta><x-slot:time>29 Nov, 14:20</x-slot:time>
                    </x-activity-feed-row>
                </ol>
            </div>
            <div class="rounded-3xl border border-border-subtle bg-surface p-5 sm:p-6">
                <h2 class="text-lg font-semibold">Interactive field row dan amount input</h2>
                <div class="mt-4 divide-y divide-slate-100 rounded-2xl border border-slate-100">
                    <x-transaction-field-row icon="wallet" label="Akun kas"><button type="button" class="flex min-h-11 w-full items-center justify-end gap-2 text-right text-sm"><span>Kas Operasional</span><x-app-icon name="chevron" class="size-4 -rotate-90 text-slate-400" /></button></x-transaction-field-row>
                    <x-transaction-field-row icon="clipboard" label="Deskripsi"><input value="Perlengkapan rapat" class="min-h-11 w-full border-0 bg-transparent py-2 text-right text-sm focus:ring-0" aria-label="Deskripsi contoh" /></x-transaction-field-row>
                </div>
                <label class="mt-5 block"><span class="mb-2 block text-xs font-medium text-slate-600">Nominal</span><span class="flex min-h-14 items-center gap-3 rounded-xl border border-slate-300 bg-white px-4 shadow-sm"><span class="text-sm font-medium text-slate-500">Rp</span><input value="200.000" inputmode="decimal" class="min-h-11 w-full border-0 bg-transparent py-3 text-right text-2xl font-semibold tabular-nums focus:ring-0" aria-label="Nominal contoh" /></span></label>
                <div class="mt-5">
                    <h3 class="text-sm font-semibold">Sticky action footer</h3>
                    <div class="relative mt-3 min-h-[4.75rem] overflow-hidden rounded-2xl border border-border-subtle bg-canvas">
                        <x-form-action-bar :preview="true" content-class="flex w-full justify-end gap-2 px-3 py-2.5">
                            <button type="button" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-border-control bg-surface px-4 text-sm font-medium text-text-secondary">Batal</button>
                            <button type="button" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-brand-primary px-4 text-sm font-semibold text-text-inverse">Simpan draft</button>
                        </x-form-action-bar>
                    </div>
                </div>
            </div>
        </section>

        <section aria-labelledby="search-filter-title" class="scroll-mt-24 rounded-3xl border border-border-subtle bg-surface p-5 sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 id="search-filter-title" class="scroll-mt-24 text-lg font-semibold">Search bar dan filter</h2>
                    <p class="mt-1 text-sm text-slate-500">Cari transaksi, lalu buka filter saat diperlukan.</p>
                </div>
            </div>
            <div class="mt-4 flex min-w-0 items-center gap-2.5 sm:gap-3">
                    <label class="relative min-w-0 flex-1">
                        <span class="sr-only">Cari transaksi</span>
                        <x-app-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
                        <input type="search" placeholder="Cari transaksi..." class="min-h-11 w-full rounded-xl border border-slate-300 bg-white py-2 pl-10 pr-3.5 text-sm shadow-sm placeholder:text-slate-400 focus:border-brand-500 focus:ring-1 focus:ring-brand-500" />
                    </label>
                    <details data-viewport-popover data-popover-mobile="sheet" data-popover-align="end" class="shrink-0">
                        <summary data-popover-trigger aria-label="Buka filter transaksi, 2 filter aktif" aria-haspopup="dialog" aria-expanded="false" class="inline-flex min-h-11 cursor-pointer list-none items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-3.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-brand-300 hover:bg-brand-50 sm:px-4 [&::-webkit-details-marker]:hidden"><x-app-icon name="sliders" class="size-4" /><span>Filter</span><span aria-hidden="true" class="inline-flex min-w-5 items-center justify-center rounded-full bg-brand-50 px-1.5 py-0.5 text-xs font-semibold tabular-nums text-brand-800">2</span></summary>
                        <button type="button" data-popover-backdrop class="app-viewport-popover-backdrop" aria-label="Tutup filter transaksi" tabindex="-1" hidden></button>
                        <div data-popover-panel role="dialog" aria-label="Filter cepat transaksi" tabindex="-1" hidden class="app-overlay-panel">
                            <div class="mb-4 flex items-center justify-between"><h3 class="text-base font-semibold">Filter cepat</h3><button type="button" data-popover-close aria-label="Tutup filter transaksi" class="app-overlay-close"><x-app-icon name="close" class="size-4" /></button></div>
                            <form data-custom-selects action="#search-filter-title" method="get" onsubmit="return false" class="app-overlay-scroll space-y-4">
                                <label for="transaction-period-filter" class="block"><span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Periode</span><select id="transaction-period-filter" class="min-h-11 w-full"><option selected>Bulan ini</option><option>30 hari terakhir</option><option>Semua periode</option></select></label>
                                <label for="transaction-type-filter" class="block"><span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Jenis transaksi</span><select id="transaction-type-filter" class="min-h-11 w-full"><option>Semua jenis</option><option selected>Pengeluaran</option><option>Pemasukan</option></select></label>
                                <div class="flex gap-2 border-t border-slate-100 pt-3">
                                    <button type="button" data-popover-close class="min-h-11 flex-1 rounded-xl border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Batal</button>
                                    <button type="button" data-popover-close class="min-h-11 flex-1 rounded-xl bg-brand-800 px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-900">Terapkan filter</button>
                                </div>
                            </form>
                        </div>
                    </details>
            </div>
        </section>

        <section aria-labelledby="picker-title" class="grid grid-cols-1 gap-5 lg:grid-cols-2">
            <div class="rounded-3xl border border-border-subtle bg-surface p-5 sm:p-6">
                <h2 id="picker-title" class="text-lg font-semibold">Category picker dan account picker</h2>
                <p class="mt-1 text-sm text-slate-500">Contoh pemicu dan overlay mengikuti viewport-aware pattern aktual.</p>
                <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <details data-viewport-popover data-popover-mobile="fullscreen" data-popover-desktop="modal" data-popover-align="start">
                        <summary data-popover-trigger aria-haspopup="dialog" aria-expanded="false" class="flex min-h-11 w-full cursor-pointer list-none items-center justify-between rounded-xl border border-slate-300 bg-white px-3.5 text-left text-sm font-medium [&::-webkit-details-marker]:hidden"><span>Perlengkapan / Alat tulis</span><x-app-icon name="chevron" class="size-4 -rotate-90 text-slate-400" /></summary>
                        <button type="button" data-popover-backdrop class="app-viewport-popover-backdrop" aria-label="Tutup pemilih kategori" tabindex="-1" hidden></button>
                        <div data-popover-panel role="dialog" aria-label="Pilih kategori" tabindex="-1" hidden class="app-overlay-panel">
                            <h3 class="text-base font-semibold">Pilih kategori</h3><input placeholder="Cari kategori..." class="mt-4 min-h-11 rounded-xl border border-slate-300 px-3 text-sm" />
                            <button class="mt-3 flex min-h-11 items-center gap-3 rounded-xl bg-brand-50 px-3 text-sm font-semibold text-brand-900"><x-app-icon name="receipt" class="size-4" />Perlengkapan</button>
                            <button class="ml-8 flex min-h-11 items-center px-3 text-sm text-slate-700">Alat tulis</button><button class="ml-8 flex min-h-11 items-center px-3 text-sm text-slate-700">Kebersihan</button>
                        </div>
                    </details>
                    <details data-viewport-popover data-popover-mobile="sheet" data-popover-align="end">
                        <summary data-popover-trigger aria-haspopup="dialog" aria-expanded="false" class="flex min-h-11 w-full cursor-pointer list-none items-center justify-between rounded-xl border border-slate-300 bg-white px-3.5 text-left text-sm font-medium [&::-webkit-details-marker]:hidden"><span>Kas Operasional</span><x-app-icon name="chevron" class="size-4 -rotate-90 text-slate-400" /></summary>
                        <button type="button" data-popover-backdrop class="app-viewport-popover-backdrop" aria-label="Tutup pemilih akun kas" tabindex="-1" hidden></button>
                        <div data-popover-panel role="dialog" aria-label="Pilih akun kas" tabindex="-1" hidden class="app-overlay-panel">
                            <h3 class="text-base font-semibold">Pilih akun kas</h3><button class="mt-3 flex min-h-14 w-full items-center justify-between rounded-xl bg-brand-50 px-3 text-sm font-semibold text-brand-900">Kas Operasional <span>Rp 18.500.000</span></button><button class="mt-1 flex min-h-14 w-full items-center justify-between rounded-xl px-3 text-sm">Kas Kecil <span>Rp 5.300.000</span></button>
                        </div>
                    </details>
                </div>
            </div>
            <div class="rounded-3xl border border-border-subtle bg-surface p-5 sm:p-6">
                <h2 class="text-lg font-semibold">Popover, bottom sheet, dan dialog</h2>
                <p class="mt-1 text-sm text-slate-500">Buka contoh ini untuk melihat collision handling dan overlay sesuai lebar layar.</p>
                <details data-viewport-popover data-popover-mobile="sheet" data-popover-align="end" class="mt-4">
                    <summary data-popover-trigger aria-haspopup="dialog" aria-expanded="false" class="inline-flex min-h-11 cursor-pointer list-none items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 text-sm font-semibold [&::-webkit-details-marker]:hidden"><x-app-icon name="sliders" class="size-4" />Buka panel contoh</summary>
                    <button type="button" data-popover-backdrop class="app-viewport-popover-backdrop" aria-label="Tutup panel contoh" tabindex="-1" hidden></button>
                    <div data-popover-panel role="dialog" aria-label="Panel filter contoh" tabindex="-1" hidden class="app-overlay-panel">
                        <div class="mb-4 flex items-center justify-between"><h3 class="font-semibold">Filter cepat</h3><button type="button" data-popover-close aria-label="Tutup panel" class="app-overlay-close"><x-app-icon name="close" class="size-4" /></button></div>
                        <label class="block text-sm text-slate-600">Jenis transaksi<select class="mt-1 min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm"><option>Semua jenis</option><option>Pengeluaran</option></select></label>
                        <button type="button" data-popover-close class="mt-5 min-h-11 w-full rounded-xl bg-brand-800 text-sm font-semibold text-white">Terapkan filter</button>
                    </div>
                </details>
                <details data-viewport-popover data-popover-mobile="fullscreen" data-popover-desktop="modal" data-popover-align="end" class="ml-2 mt-4 inline-block">
                    <summary data-popover-trigger aria-haspopup="dialog" aria-expanded="false" class="inline-flex min-h-11 cursor-pointer list-none items-center rounded-xl border border-slate-300 bg-white px-4 text-sm font-semibold [&::-webkit-details-marker]:hidden">Dialog konfirmasi</summary>
                    <button type="button" data-popover-backdrop class="app-viewport-popover-backdrop" aria-label="Tutup dialog konfirmasi" tabindex="-1" hidden></button>
                    <div data-popover-panel role="dialog" aria-label="Konfirmasi tindakan" tabindex="-1" hidden class="app-overlay-panel">
                        <h3 class="text-lg font-semibold">Batalkan transaksi?</h3><p class="mt-2 text-sm leading-6 text-slate-600">Tindakan ini memerlukan alasan dan akan dicatat pada riwayat aktivitas.</p>
                        <div class="mt-5 flex justify-end gap-2"><button type="button" data-popover-close class="min-h-11 rounded-xl border border-slate-300 px-4 text-sm font-medium">Kembali</button><button type="button" data-popover-close class="min-h-11 rounded-xl bg-danger px-4 text-sm font-semibold text-white">Lanjutkan</button></div>
                    </div>
                </details>
                <div class="mt-5 max-w-sm"><x-date-picker id="showcase-date" name="showcase_date" value="2026-11-30" label="Tanggal contoh" :required="false" /></div>
            </div>
        </section>

        <section aria-labelledby="feedback-title" class="grid grid-cols-1 gap-5 lg:grid-cols-3">
            <div class="rounded-3xl border border-border-subtle bg-surface p-5"><h2 id="feedback-title" class="font-semibold">Alert dan error</h2><div role="status" class="mt-4 rounded-2xl bg-brand-50 px-4 py-3 text-sm text-brand-900">Draft berhasil disimpan.</div><div role="alert" class="mt-3 rounded-2xl bg-danger-soft px-4 py-3 text-sm text-danger-text">Periksa kembali nominal dan akun kas.</div></div>
            <div class="rounded-3xl border border-border-subtle bg-surface p-5"><h2 class="font-semibold">Empty state dan loading</h2><div class="mt-4 rounded-2xl bg-slate-50 p-4 text-center"><span class="mx-auto flex size-10 items-center justify-center rounded-xl bg-brand-50 text-brand-800"><x-app-icon name="receipt" class="size-5" /></span><p class="mt-3 text-sm font-semibold">Belum ada catatan</p><p class="mt-1 text-xs text-slate-500">Transaksi baru akan muncul di sini.</p></div><div class="mt-4 animate-pulse space-y-2" aria-label="Memuat contoh" role="status"><span class="block h-3 w-2/3 rounded bg-slate-200"></span><span class="block h-3 w-full rounded bg-slate-100"></span></div></div>
            <div class="rounded-3xl border border-border-subtle bg-surface p-5"><h2 class="font-semibold">Pagination</h2><nav aria-label="Halaman contoh" class="mt-4 flex items-center justify-between"><button class="min-h-11 rounded-lg border border-slate-200 px-3 text-sm text-slate-500">Sebelumnya</button><span class="text-sm text-slate-600">Halaman 1 dari 4</span><button class="min-h-11 rounded-lg border border-slate-200 px-3 text-sm font-medium">Berikutnya</button></nav><p class="mt-4 text-xs text-slate-500">Gunakan link pagination Laravel; pertahankan query filter.</p></div>
        </section>

        <section aria-labelledby="table-title" class="rounded-3xl border border-border-subtle bg-surface p-5 sm:p-6">
            <h2 id="table-title" class="text-lg font-semibold">Tabel dan report preview</h2>
            <p class="mt-1 text-sm text-slate-500">Untuk laporan padat: beri konteks, angka rata kanan, dan sediakan scroll horizontal pada mobile.</p>
            <div role="region" aria-label="Contoh tabel laporan, dapat digulir horizontal" tabindex="0" class="mt-4 overflow-x-auto rounded-xl border border-slate-200"><table class="min-w-[640px] text-left text-sm"><thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-4 py-3">Tanggal</th><th class="px-4 py-3">Referensi / uraian</th><th class="px-4 py-3">Sumber</th><th class="px-4 py-3 text-right">Nominal</th></tr></thead><tbody class="divide-y divide-slate-100"><tr><td class="whitespace-nowrap px-4 py-3">30 Nov 2026</td><td class="px-4 py-3">Perlengkapan rapat<span class="block text-xs text-slate-500">EXP/202611/0042</span></td><td class="px-4 py-3">Transaksi</td><td class="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums">Rp 200.000</td></tr><tr><td class="whitespace-nowrap px-4 py-3">29 Nov 2026</td><td class="px-4 py-3">Belanja kegiatan<span class="block text-xs text-slate-500">ADV/202611/0013</span></td><td class="px-4 py-3">Bon diterima</td><td class="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums">Rp 450.000</td></tr></tbody></table></div>
        </section>

        <section aria-labelledby="responsive-title" class="rounded-3xl border border-slate-200 bg-white p-5 sm:p-6">
            <div class="flex flex-wrap items-end justify-between gap-3"><div><p class="text-xs font-semibold uppercase tracking-[0.12em] text-brand-800">Desktop moodboard</p><h2 id="responsive-title" class="mt-1 text-xl font-semibold">Dashboard desktop Keuangan Sarpras · 1440 px</h2><p class="mt-1 text-sm text-slate-500">Sidebar, aksi header, saldo, akun kas, kotak tugas, ringkasan periode, dan tiga aktivitas terbaru mengikuti dashboard aktual.</p></div><span class="rounded-full bg-brand-50 px-3 py-1.5 text-xs font-semibold text-brand-900">Menu desktop · sidebar</span></div>
            <div role="region" aria-label="Moodboard dashboard desktop, contoh dapat digulir horizontal" tabindex="0" class="mt-5 overflow-x-auto rounded-2xl border border-slate-200 bg-slate-100 p-3">
                <div class="min-w-[1100px] overflow-hidden rounded-xl bg-brand-canvas text-slate-900 shadow-sm">
                    <div class="grid min-h-[610px] grid-cols-[200px_minmax(0,1fr)]">
                        <aside class="flex flex-col border-r border-slate-200 bg-white">
                            <div class="flex items-center gap-2.5 border-b border-slate-100 px-4 py-5"><span class="flex size-9 items-center justify-center rounded-xl bg-brand-800 text-white"><x-app-icon name="wallet" class="size-[1.125rem]" /></span><span><span class="block text-sm font-semibold">SpendCheck</span><span class="block text-[0.62rem] text-slate-500">Keuangan operasional</span></span></div>
                            <nav aria-label="Menu desktop Keuangan Sarpras" class="flex-1 space-y-1 px-2.5 py-4"><a href="#responsive-title" aria-current="page" class="app-nav-link"><x-app-icon name="home" class="size-[1.125rem]" />Beranda</a><a href="#responsive-title" class="app-nav-link"><x-app-icon name="clipboard" class="size-[1.125rem]" />Pemeriksaan</a><a href="#responsive-title" class="app-nav-link"><x-app-icon name="receipt" class="size-[1.125rem]" />Transaksi</a><a href="#responsive-title" class="app-nav-link"><x-app-icon name="briefcase" class="size-[1.125rem]" />Bon operasional</a><a href="#responsive-title" class="app-nav-link"><x-app-icon name="wallet" class="size-[1.125rem]" />Arus kas</a><a href="#responsive-title" class="app-nav-link"><x-app-icon name="chart" class="size-[1.125rem]" />Laporan</a><p class="px-3 pb-1 pt-5 text-[0.62rem] font-semibold uppercase tracking-[0.12em] text-slate-400">Pengaturan</p><details open class="group"><summary class="app-nav-link list-none cursor-pointer [&::-webkit-details-marker]:hidden"><x-app-icon name="settings" class="size-[1.125rem]" /><span class="flex-1">Data &amp; pengaturan</span><x-app-icon name="chevron" class="size-4 transition-transform group-open:rotate-180" /></summary><div class="ml-4 mt-1 space-y-1 border-l border-slate-200 py-1 pl-2"><p class="px-3 pb-1 pt-2 text-[0.58rem] font-medium uppercase tracking-wide text-slate-400">Akses</p><a href="#responsive-title" class="app-nav-link min-h-11 px-2.5 text-xs"><x-app-icon name="building" class="size-4" />Unit kerja</a><p class="px-3 pb-1 pt-2 text-[0.58rem] font-medium uppercase tracking-wide text-slate-400">Data master</p><a href="#responsive-title" class="app-nav-link min-h-11 px-2.5 text-xs"><x-app-icon name="database" class="size-4" />Kategori</a><a href="#responsive-title" class="app-nav-link min-h-11 px-2.5 text-xs"><x-app-icon name="database" class="size-4" />Akun kas</a></div></details></nav>
                            <div class="border-t border-slate-100 px-4 py-3"><p class="text-xs font-medium">humay</p><p class="mt-0.5 text-[0.62rem] text-slate-500">Keuangan Sarpras</p></div>
                        </aside>
                        <div class="min-w-0">
                            <header class="flex h-14 items-center justify-between border-b border-slate-200 bg-white px-5"><div><p class="text-xs font-medium">humay</p><p class="text-[0.62rem] text-slate-500">Keuangan Sarpras</p></div><div class="flex items-center gap-2"><button type="button" class="app-quick-action min-h-11 px-3 text-xs"><x-app-icon name="plus" class="size-4" />Tambah</button><span class="px-2 text-xs text-slate-600">Keluar</span></div></header>
                            <main class="space-y-4 p-5">
                                <div class="flex items-center justify-between"><h3 class="text-xl font-semibold">Beranda</h3><button type="button" aria-label="Pilih periode" class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-700 shadow-sm"><x-app-icon name="sliders" class="size-4" /><span>Periode 01 Nov – 30 Nov 2026</span><x-app-icon name="chevron" class="size-3.5" /></button></div>
                                <section class="relative isolate overflow-hidden rounded-3xl bg-gradient-to-br from-brand-900 via-brand-900 to-brand-950 p-5 text-white ring-1 ring-inset ring-white/10"><span aria-hidden="true" class="pointer-events-none absolute -right-20 -top-28 size-72 rounded-full border border-white/10 bg-white/[0.025]"></span><div class="relative z-10 grid grid-cols-[minmax(0,1.2fr)_minmax(0,0.8fr)] items-end gap-5"><div><div class="flex items-center gap-2"><span class="flex size-7 items-center justify-center rounded-lg border border-white/10 bg-white/[0.08] text-brand-100"><x-app-icon name="wallet" class="size-3.5" /></span><p class="text-xs text-brand-100">Saldo saat ini</p></div><p class="mt-2 text-3xl font-semibold tabular-nums">Rp 23.800.000</p><p class="mt-1 text-[0.65rem] text-brand-100">Seluruh akun kas</p></div><div class="grid grid-cols-2 gap-2"><div class="rounded-xl border border-white/10 bg-white/[0.08] px-3 py-2.5"><p class="text-[0.65rem] text-brand-100">Kas masuk</p><p class="mt-1 text-sm font-semibold tabular-nums">+Rp 25.000.000</p></div><div class="rounded-xl border border-white/10 bg-white/[0.08] px-3 py-2.5"><p class="text-[0.65rem] text-brand-100">Kas keluar</p><p class="mt-1 text-sm font-semibold tabular-nums">−Rp 1.200.000</p></div></div></div><div class="relative z-10 mt-3 border-t border-white/15 pt-2 text-[0.62rem] text-brand-100">Transfer internal termasuk mutasi kas, tetapi bukan pendapatan atau pengeluaran.</div></section>
                                <div class="grid grid-cols-[1.35fr_0.9fr] items-start gap-4">
                                    <div class="space-y-4">
                                        <section><div class="mb-2 flex items-center justify-between"><h4 class="text-sm font-semibold">Akun kas</h4><span class="text-xs font-semibold text-brand-800">Lihat arus kas</span></div><div class="grid grid-cols-2 gap-2"><div class="rounded-2xl border border-border-subtle bg-surface p-3"><div class="flex items-center gap-2 text-[0.62rem] text-slate-500"><x-app-icon name="bank" class="size-4 text-brand-800" />Rekening bank</div><p class="mt-2 text-xs font-semibold">KB Bukopin Syariah</p><p class="mt-1 font-semibold tabular-nums">Rp 0</p></div><div class="rounded-2xl border border-border-subtle bg-surface p-3"><div class="flex items-center gap-2 text-[0.62rem] text-slate-500"><x-app-icon name="cash" class="size-4 text-brand-800" />Uang tunai</div><p class="mt-2 text-xs font-semibold">Tunai</p><p class="mt-1 font-semibold tabular-nums">Rp 23.800.000</p></div></div></section>
                                        <section><div class="mb-2 flex items-center justify-between"><div><h4 class="text-sm font-semibold">Aktivitas terbaru</h4><p class="text-[0.62rem] text-slate-500">Catatan terbaru sesuai izin Anda.</p></div><span class="text-xs font-semibold text-brand-800">Semua transaksi</span></div><div class="divide-y divide-slate-100 rounded-2xl border border-border-subtle bg-surface px-3"><div class="flex items-center justify-between gap-4 py-3"><span><span class="block text-xs font-semibold">Banner foto</span><span class="text-[0.6rem] text-slate-500">Pengeluaran | EXP/202611/0004 | humay</span></span><span class="text-right"><span class="block text-xs font-semibold text-danger-text">−Rp 200.000</span><span class="text-[0.6rem] text-slate-500">Diajukan</span></span></div><div class="flex items-center justify-between gap-4 py-3"><span><span class="block text-xs font-semibold">Banner foto</span><span class="text-[0.6rem] text-slate-500">Pengeluaran | EXP/202611/0003 | humay</span></span><span class="text-right"><span class="block text-xs font-semibold text-danger-text">−Rp 450.000</span><span class="text-[0.6rem] text-slate-500">Tercatat</span></span></div><div class="flex items-center justify-between gap-4 py-3"><span><span class="block text-xs font-semibold">Kasbon November</span><span class="text-[0.6rem] text-slate-500">Pemasukan | INC/202611/0001 | humay</span></span><span class="text-right"><span class="block text-xs font-semibold text-success-text">+Rp 25.000.000</span><span class="text-[0.6rem] text-slate-500">Tercatat</span></span></div></div></section>
                                    </div>
                                    <div class="space-y-4"><section class="rounded-2xl border border-border-subtle bg-surface p-4"><div class="flex items-center gap-2"><h4 class="text-sm font-semibold">Kotak tugas</h4><span class="rounded-full bg-brand-50 px-2 py-0.5 text-[0.6rem] font-semibold text-brand-900">1</span></div><p class="mt-1 text-[0.62rem] text-slate-500">Pekerjaan yang perlu ditindaklanjuti.</p><div class="mt-3 border-t border-slate-100 pt-3"><p class="text-xs font-semibold">Periksa transaksi · Banner foto</p><p class="mt-1 text-[0.6rem] text-slate-500">EXP/202611/0004 · Diajukan oleh Anda</p><p class="mt-2 text-xs font-semibold">Rp 200.000</p></div></section><section class="rounded-2xl border border-border-subtle bg-surface p-4"><h4 class="text-sm font-semibold">Ringkasan periode</h4><p class="mt-1 text-[0.62rem] text-slate-500">01 Nov – 30 Nov 2026</p><dl class="mt-3 divide-y divide-slate-100 text-xs"><div class="flex justify-between py-2"><dt class="text-slate-600">Kas masuk</dt><dd class="font-semibold text-success-text">Rp 25.000.000</dd></div><div class="flex justify-between py-2"><dt class="text-slate-600">Kas keluar</dt><dd class="font-semibold">Rp 1.200.000</dd></div><div class="flex justify-between py-2"><dt class="text-slate-600">Pengeluaran terverifikasi</dt><dd class="font-semibold">Rp 1.200.000</dd></div><div class="flex justify-between py-2"><dt class="text-slate-600">Bon belum selesai</dt><dd class="font-semibold">0</dd></div></dl></section></div>
                                </div>
                                <details class="group rounded-2xl border border-border-subtle bg-surface p-4"><summary class="flex cursor-pointer list-none items-center justify-between text-sm font-semibold [&::-webkit-details-marker]:hidden">Lihat tren<x-app-icon name="chevron" class="size-4 transition-transform group-open:rotate-180" /></summary><p class="mt-1 text-xs text-slate-500">Analitik ringkas untuk periode yang dipilih.</p></details>
                            </main>
                        </div>
                    </div>
                </div>
        </section>
        <section id="admin-patterns" aria-labelledby="admin-title" class="space-y-5">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="text-sm font-semibold text-brand-800">Katalog pola halaman</p>
                    <h2 id="admin-title" class="mt-1 text-2xl font-semibold tracking-tight">Bagian Keuangan Sarpras</h2>
                    <p class="mt-1 max-w-2xl text-sm leading-6 text-slate-600">Referensi mengikuti ruang kerja Keuangan Sarpras: dashboard, tugas, transaksi, arus kas, laporan, dan pengelolaan data master sesuai izin. Semua data di bawah hanya contoh visual.</p>
                </div>
                <span class="rounded-full bg-slate-100 px-3 py-1.5 text-xs font-medium text-slate-600">Satu halaman · demo lokal</span>
            </div>

            <section aria-labelledby="admin-page-header-title" class="rounded-3xl border border-slate-200 bg-white p-5 sm:p-6">
                <h3 id="admin-page-header-title" class="text-lg font-semibold">Path / breadcrumb dan page header</h3>
                <nav aria-label="Breadcrumb contoh" class="mt-4 flex flex-wrap items-center gap-2 text-sm text-slate-500">
                    <a href="#admin-patterns" class="hover:text-brand-800">Beranda</a>
                    <x-app-icon name="chevron" class="size-3 -rotate-90" />
                    <span>Data &amp; pengaturan</span>
                    <x-app-icon name="chevron" class="size-3 -rotate-90" />
                    <span class="font-medium text-slate-800" aria-current="page">Kategori</span>
                </nav>
                <div class="mt-5 flex flex-wrap items-center justify-between gap-4 border-t border-slate-100 pt-5">
                    <div><h4 class="text-2xl font-semibold tracking-tight">Kategori</h4><p class="mt-1 text-sm text-slate-600">Kelola data kategori dan status penggunaannya.</p></div>
                    <button type="button" class="app-quick-action"><x-app-icon name="plus" class="size-4" />Tambah kategori</button>
                </div>
            </section>

            <div class="grid grid-cols-1 gap-5 xl:grid-cols-[minmax(240px,0.8fr)_minmax(0,1.7fr)]">
                <section aria-labelledby="admin-navigation-title" class="rounded-3xl border border-slate-200 bg-white p-5 sm:p-6">
                    <h3 id="admin-navigation-title" class="text-lg font-semibold">Menu dan submenu Keuangan Sarpras</h3>
                    <p class="mt-1 text-sm text-slate-500">Susunan mengikuti navigasi role Keuangan Sarpras yang dibentuk dari permission aplikasi.</p>
                    <nav aria-label="Contoh menu admin" class="mt-4 space-y-1">
                        <a href="#admin-patterns" class="app-nav-link"><x-app-icon name="home" class="size-[1.125rem]" /><span>Beranda</span></a>
                        <a href="#admin-patterns" class="app-nav-link"><x-app-icon name="clipboard" class="size-[1.125rem]" /><span>Pemeriksaan</span></a>
                        <a href="#admin-patterns" class="app-nav-link"><x-app-icon name="receipt" class="size-[1.125rem]" /><span>Transaksi</span></a>
                        <a href="#admin-patterns" class="app-nav-link"><x-app-icon name="briefcase" class="size-[1.125rem]" /><span>Bon operasional</span></a>
                        <a href="#admin-patterns" class="app-nav-link"><x-app-icon name="wallet" class="size-[1.125rem]" /><span>Arus kas</span></a>
                        <a href="#admin-patterns" class="app-nav-link"><x-app-icon name="chart" class="size-[1.125rem]" /><span>Laporan</span></a>
                        <details open class="group">
                            <summary class="app-nav-link list-none cursor-pointer [&::-webkit-details-marker]:hidden"><x-app-icon name="settings" class="size-[1.125rem]" /><span class="flex-1">Data &amp; pengaturan</span><x-app-icon name="chevron" class="size-4 transition-transform group-open:rotate-180" /></summary>
                            <div class="ml-5 mt-1 space-y-1 border-l border-slate-200 py-1 pl-3">
                                <p class="px-3 pb-1 pt-2 text-[0.65rem] font-medium uppercase tracking-[0.1em] text-slate-400">Akses</p>
                                <a href="#admin-patterns" class="app-nav-link min-h-11 px-3 text-[0.8125rem]"><x-app-icon name="building" class="size-4" />Unit kerja</a>
                                <p class="px-3 pb-1 pt-3 text-[0.65rem] font-medium uppercase tracking-[0.1em] text-slate-400">Data master</p>
                                <a href="#admin-patterns" aria-current="page" class="app-nav-link min-h-11 bg-brand-50 px-3 text-[0.8125rem] text-brand-900"><x-app-icon name="database" class="size-4" />Kategori</a>
                                <a href="#admin-patterns" class="app-nav-link min-h-11 px-3 text-[0.8125rem]"><x-app-icon name="database" class="size-4" />Akun kas</a>
                                <a href="#admin-patterns" class="app-nav-link min-h-11 px-3 text-[0.8125rem]"><x-app-icon name="database" class="size-4" />Subkategori · Kegiatan · Vendor</a>
                                <a href="#admin-patterns" class="app-nav-link min-h-11 px-3 text-[0.8125rem]"><x-app-icon name="database" class="size-4" />Sumber dana · Metode pembayaran</a>
                            </div>
                        </details>
                    </nav>
                    <details data-shell-menu class="group relative mt-5 border-t border-slate-100 pt-4">
                        <summary aria-label="Tambah baru" class="app-quick-action list-none cursor-pointer [&::-webkit-details-marker]:hidden"><x-app-icon name="plus" class="size-4" /><span>Tambah</span><x-app-icon name="chevron" class="size-4 transition-transform group-open:rotate-180" /></summary>
                        <div class="absolute left-0 top-full z-50 mt-2 w-64 rounded-2xl border border-slate-200 bg-white p-2 shadow-xl shadow-slate-950/10">
                            <p class="px-3 pb-2 pt-1 text-xs font-medium text-slate-500">Buat data master</p>
                            <a href="#admin-form-title" class="app-quick-action-item"><x-app-icon name="database" class="size-[1.125rem] text-brand-700" /><span>Kategori</span></a>
                            <a href="#admin-form-title" class="app-quick-action-item"><x-app-icon name="database" class="size-[1.125rem] text-brand-700" /><span>Akun kas</span></a>
                        </div>
                    </details>
                </section>

                <div class="space-y-5">
                    <section aria-labelledby="dashboard-widget-title" class="rounded-3xl border border-slate-200 bg-white p-5 sm:p-6">
                        <div class="flex items-start justify-between gap-3"><div><h3 id="dashboard-widget-title" class="text-lg font-semibold">Widget dashboard Keuangan Sarpras</h3><p class="mt-1 text-sm text-slate-500">Urutan dan isi mengikuti beranda role Keuangan Sarpras.</p></div><a href="#admin-patterns" class="text-sm font-medium text-brand-800">Lihat arus kas</a></div>
                        <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-[minmax(0,1.2fr)_minmax(280px,0.8fr)]">
                            <div>
                                <div class="grid grid-cols-2 gap-3">
                                    <x-account-card :account="\App\Models\CashAccount::make(['name' => 'Rekening bank', 'type' => 'bank', 'is_active' => true])" balance="Rp 18.500.000" href="#admin-patterns" />
                                    <x-account-card :account="\App\Models\CashAccount::make(['name' => 'Tunai', 'type' => 'cash', 'is_active' => true])" balance="Rp 5.300.000" href="#admin-patterns" />
                                </div>
                                <div class="mt-5 flex items-center justify-between gap-3"><div><h4 class="font-semibold">Aktivitas terbaru</h4><p class="mt-1 text-xs text-slate-500">Hanya tiga catatan terbaru ditampilkan.</p></div><a href="#admin-patterns" class="text-xs font-semibold text-brand-800">Semua transaksi</a></div>
                                <ol class="mt-3 divide-y divide-slate-100 rounded-2xl border border-slate-100 px-3 sm:px-4">
                                    <x-activity-feed-row href="#admin-patterns" icon="receipt" icon-tone="bg-danger-soft text-danger-text" amount="−Rp 200.000" amount-tone="text-danger-text" status="Diajukan"><x-slot:title>Banner foto</x-slot:title><x-slot:meta>Pengeluaran | EXP/202611/0004 | Anda</x-slot:meta><x-slot:time>26 Nov, 05:32</x-slot:time></x-activity-feed-row>
                                    <x-activity-feed-row href="#admin-patterns" icon="receipt" icon-tone="bg-danger-soft text-danger-text" amount="−Rp 450.000" amount-tone="text-danger-text" status="Tercatat"><x-slot:title>Banner foto</x-slot:title><x-slot:meta>Pengeluaran | EXP/202611/0003 | Anda</x-slot:meta><x-slot:time>26 Nov, 05:26</x-slot:time></x-activity-feed-row>
                                    <x-activity-feed-row href="#admin-patterns" icon="arrow-up-right" icon-tone="bg-success-soft text-success-text" amount="+Rp 25.000.000" amount-tone="text-success-text" status="Tercatat"><x-slot:title>Kasbon November</x-slot:title><x-slot:meta>Pemasukan | INC/202611/0001 | Anda</x-slot:meta><x-slot:time>25 Nov, 09:30</x-slot:time></x-activity-feed-row>
                                </ol>
                            </div>
                            <div class="space-y-4">
                                <div class="rounded-2xl bg-slate-50 p-4"><div class="flex items-center gap-2"><h4 class="font-semibold">Kotak tugas</h4><span class="rounded-full bg-brand-100 px-2 py-0.5 text-xs font-semibold text-brand-900">1</span></div><p class="mt-1 text-xs text-slate-500">Pekerjaan yang perlu ditindaklanjuti.</p><a href="#admin-patterns" class="mt-3 block rounded-xl bg-white p-3"><span class="block text-sm font-semibold">Periksa transaksi</span><span class="mt-1 block text-xs text-slate-500">EXP/202611/0042 · Diajukan oleh Anda</span><span class="mt-2 block text-sm font-semibold text-danger-text">Rp 200.000</span></a></div>
                                <div class="rounded-2xl border border-slate-100 p-4"><h4 class="font-semibold">Ringkasan periode</h4><p class="mt-1 text-xs text-slate-500">01 Nov – 30 Nov 2026</p><dl class="mt-3 divide-y divide-slate-100 text-sm"><div class="flex justify-between gap-3 py-2"><dt class="text-slate-600">Kas masuk</dt><dd class="font-semibold text-success-text">Rp 25.000.000</dd></div><div class="flex justify-between gap-3 py-2"><dt class="text-slate-600">Kas keluar</dt><dd class="font-semibold">Rp 1.200.000</dd></div><div class="flex justify-between gap-3 py-2"><dt class="text-slate-600">Pengeluaran terverifikasi</dt><dd class="font-semibold">Rp 1.200.000</dd></div><div class="flex justify-between gap-3 py-2"><dt class="text-slate-600">Bon belum selesai</dt><dd class="font-semibold">0</dd></div></dl></div>
                            </div>
                        </div>
                        <details class="group mt-4 rounded-2xl bg-slate-50 p-4"><summary class="flex cursor-pointer list-none items-center justify-between gap-3 text-sm font-semibold [&::-webkit-details-marker]:hidden">Lihat tren <x-app-icon name="chevron" class="size-4 transition-transform group-open:rotate-180" /></summary><p class="mt-1 text-xs text-slate-500">Analitik ringkas untuk periode yang dipilih.</p><div class="mt-4 grid h-20 grid-cols-6 items-end gap-2" aria-label="Contoh grafik tren"><span class="h-1/2 rounded-t bg-brand-100"></span><span class="h-3/4 rounded-t bg-brand-200"></span><span class="h-2/3 rounded-t bg-brand-600"></span><span class="h-full rounded-t bg-brand-800"></span><span class="h-3/5 rounded-t bg-brand-200"></span><span class="h-4/5 rounded-t bg-brand-700"></span></div></details>
                    </section>

                    <section aria-labelledby="admin-list-title" class="rounded-3xl border border-slate-200 bg-white p-5 sm:p-6">
                        <div class="flex flex-wrap items-end justify-between gap-3"><div><h3 id="admin-list-title" class="text-lg font-semibold">Daftar data dan filter</h3><p class="mt-1 text-sm text-slate-500">Pencarian, filter, status, dan hasil disusun dalam satu alur.</p></div><span class="inline-flex items-center gap-2 rounded-full border border-brand-200 bg-brand-50 px-3 py-1.5 text-xs font-semibold text-brand-900"><span class="size-1.5 rounded-full bg-brand-600"></span>FILTER AKTIF · 2</span></div>
                        <details data-viewport-popover data-popover-mobile="sheet" data-popover-align="end" class="mt-5 inline-block">
                            <summary data-popover-trigger aria-haspopup="dialog" aria-expanded="false" class="inline-flex min-h-11 cursor-pointer list-none items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-brand-300 hover:bg-brand-50 [&::-webkit-details-marker]:hidden"><x-app-icon name="sliders" class="size-4" />Filter<span class="rounded-full bg-brand-100 px-2 py-0.5 text-xs font-semibold text-brand-900">2</span></summary>
                            <button type="button" data-popover-backdrop class="app-viewport-popover-backdrop" aria-label="Tutup filter kategori" tabindex="-1" hidden></button>
                            <div data-popover-panel role="dialog" aria-label="Filter dan pencarian kategori" tabindex="-1" hidden class="app-overlay-panel">
                                <div class="mb-4 flex items-center justify-between"><h4 class="text-base font-semibold">Filter cepat</h4><button type="button" data-popover-close aria-label="Tutup panel filter" class="app-overlay-close"><x-app-icon name="close" class="size-4" /></button></div>
                                <form data-custom-selects action="#admin-patterns" method="get" onsubmit="return false" class="app-overlay-scroll space-y-3">
                                    <label for="admin-search-example" class="block"><span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Kata kunci</span><input id="admin-search-example" type="search" aria-label="Cari kategori" placeholder="Nama atau kode kategori" class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 text-sm shadow-sm transition focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/15"></label>
                                    <label for="admin-status-example" class="block"><span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Status</span><select id="admin-status-example" aria-label="Status kategori" class="min-h-11 w-full"><option>Semua status</option><option>Aktif</option><option>Nonaktif</option></select></label>
                                    <label for="admin-parent-example" class="block"><span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Kategori induk</span><select id="admin-parent-example" aria-label="Kategori induk" class="min-h-11 w-full"><option>Semua kategori induk</option><option>Operasional</option></select></label>
                                    <div class="flex flex-wrap gap-2 border-t border-slate-100 pt-3"><span class="rounded-full border border-brand-200 bg-brand-50 px-3 py-1.5 text-xs font-medium text-brand-900">Status: Aktif</span><span class="rounded-full border border-brand-200 bg-brand-50 px-3 py-1.5 text-xs font-medium text-brand-900">Kategori: Operasional</span></div>
                                    <button type="button" data-popover-close class="mt-2 min-h-11 w-full rounded-xl bg-brand-800 px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-900">Terapkan filter</button>
                                </form>
                            </div>
                        </details>
                        <div class="mt-4 flex items-center justify-between gap-3"><p class="text-sm font-semibold text-slate-800">Hasil pencarian</p><span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-medium tabular-nums text-slate-600">1 data</span></div>                        <div role="region" aria-label="Contoh hasil pencarian master data, tabel dapat digulir horizontal" tabindex="0" class="mt-4 overflow-x-auto rounded-xl border border-slate-200"><table class="min-w-[640px] w-full text-left text-sm"><thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-4 py-3">Kode</th><th class="px-4 py-3">Nama</th><th class="px-4 py-3">Keterangan</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Aksi</th></tr></thead><tbody><tr class="border-t border-slate-100"><td class="px-4 py-3 font-medium text-brand-800">LPS</td><td class="px-4 py-3">Operasional Sarpras</td><td class="px-4 py-3 text-slate-500">—</td><td class="px-4 py-3"><span class="rounded-full bg-success-soft px-2.5 py-1 text-xs font-medium text-success-text">Aktif</span></td><td class="px-4 py-3 text-right"><button type="button" class="min-h-11 font-medium text-brand-800">Edit</button></td></tr></tbody></table></div>
                        <nav aria-label="Pagination contoh" class="mt-4 flex flex-col items-start gap-3 text-sm sm:flex-row sm:items-center sm:justify-between"><span class="text-slate-500">Menampilkan 1–1 dari 1 data</span><div class="flex max-w-full flex-wrap gap-2"><button type="button" disabled class="min-h-11 rounded-lg border border-slate-200 px-3 text-slate-400">Sebelumnya</button><button type="button" class="min-h-11 rounded-lg border border-slate-300 px-3 font-medium">1</button><button type="button" disabled class="min-h-11 rounded-lg border border-slate-200 px-3 text-slate-400">Berikutnya</button></div></nav>
                    </section>
                </div>
            </div>

            <section aria-labelledby="admin-form-title" class="rounded-3xl border border-slate-200 bg-white p-5 sm:p-6">
                <div class="max-w-3xl"><h3 id="admin-form-title" class="text-lg font-semibold">Form tambah data master</h3><p class="mt-1 text-sm leading-6 text-slate-500">Contoh field admin termasuk subkategori, kegiatan, vendor, akun kas, sumber dana, dan metode pembayaran. Setiap input memiliki label dan border yang jelas.</p></div>
                <form data-custom-selects action="#admin-patterns" method="get" onsubmit="return false" class="mt-5 max-w-4xl space-y-5">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div><label for="example-code" class="mb-1.5 block text-sm font-medium text-slate-800">Kode <span class="text-danger-text">*</span></label><input id="example-code" name="code" value="ATK" class="min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600"><p class="mt-1 text-xs text-slate-500">Kode singkat untuk identifikasi data.</p></div>
                        <div><label for="example-name" class="mb-1.5 block text-sm font-medium text-slate-800">Nama <span class="text-danger-text">*</span></label><input id="example-name" name="name" value="Alat tulis kantor" class="min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600"></div>
                        <div><label for="example-subcategory" class="mb-1.5 block text-sm font-medium text-slate-800">Subkategori</label><select id="example-subcategory" class="min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600"><option>Pilih subkategori</option><option selected>Perlengkapan kantor</option></select></div>
                        <div><label for="example-activity" class="mb-1.5 block text-sm font-medium text-slate-800">Kegiatan</label><select id="example-activity" class="min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600"><option>Pilih kegiatan</option><option selected>Operasional rutin</option></select></div>
                        <div><label for="example-vendor" class="mb-1.5 block text-sm font-medium text-slate-800">Vendor</label><select id="example-vendor" class="min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600"><option>Pilih vendor</option><option selected>CV Sumber Makmur</option></select></div>
                        <div><label for="example-cash-account" class="mb-1.5 block text-sm font-medium text-slate-800">Akun kas</label><select id="example-cash-account" class="min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600"><option>Pilih akun kas</option><option selected>Kas Operasional</option></select></div>
                        <div><label for="example-fund-source" class="mb-1.5 block text-sm font-medium text-slate-800">Sumber dana</label><select id="example-fund-source" class="min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600"><option>Pilih sumber dana</option><option selected>Anggaran operasional</option></select></div>
                        <div><label for="example-payment-method" class="mb-1.5 block text-sm font-medium text-slate-800">Metode pembayaran</label><select id="example-payment-method" class="min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600"><option>Pilih metode pembayaran</option><option selected>Transfer bank</option></select></div>
                        <div><x-date-picker id="example-effective-date" name="effective_date" value="2026-11-30" label="Tanggal berlaku" :required="false" /></div>
                        <div><label for="example-status" class="mb-1.5 block text-sm font-medium text-slate-800">Status</label><select id="example-status" class="min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600"><option selected>Aktif</option><option>Nonaktif</option></select></div>
                        <div class="sm:col-span-2"><label for="example-description" class="mb-1.5 block text-sm font-medium text-slate-800">Keterangan</label><textarea id="example-description" rows="3" placeholder="Tambahkan keterangan bila diperlukan" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm placeholder:text-slate-400 focus:border-brand-600 focus:outline-none focus:ring-1 focus:ring-brand-600"></textarea></div>
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div><label for="example-error" class="mb-1.5 block text-sm font-medium text-slate-800">Contoh field dengan error</label><input id="example-error" aria-invalid="true" aria-describedby="example-error-message" value="ATK" class="min-h-11 w-full rounded-lg border border-danger-border bg-white px-3.5 py-2.5 text-sm shadow-sm focus:outline-none focus:ring-1 focus:ring-danger"><p id="example-error-message" class="mt-1 text-xs text-danger-text">Kode sudah digunakan. Masukkan kode lain.</p></div>
                        <div><label for="example-disabled" class="mb-1.5 block text-sm font-medium text-slate-500">Contoh field nonaktif</label><input id="example-disabled" disabled value="Terisi dari sistem" class="min-h-11 w-full rounded-lg border border-slate-200 bg-slate-100 px-3.5 py-2.5 text-sm text-slate-500"></div>
                    </div>
                    <div class="flex flex-wrap gap-3 border-t border-slate-100 pt-5"><button type="button" class="app-quick-action">Simpan</button><button type="button" class="min-h-11 rounded-xl border border-slate-300 bg-white px-4 text-sm font-semibold">Batal</button><span class="self-center text-xs text-slate-500">Label, field, help text, dan error ditempatkan berdekatan.</span></div>
                </form>
            </section>
        </section>

        <section aria-labelledby="dos-title" class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div class="rounded-3xl border border-success-border bg-success-soft p-5"><h2 id="dos-title" class="font-semibold text-success-strongest">Do</h2><ul class="mt-3 list-inside list-disc space-y-2 text-sm text-success-strongest"><li>Satu aksi utama per konteks.</li><li>Label status berupa teks dan warna semantik.</li><li>Ringkasan dahulu, detail lanjutan saat diminta.</li><li>Jelaskan dampak kas dan beban dengan istilah tepat.</li></ul></div>
            <div class="rounded-3xl border border-danger-border-subtle bg-danger-soft p-5"><h2 class="font-semibold text-danger-strong">Don’t</h2><ul class="mt-3 list-inside list-disc space-y-2 text-sm text-danger-strong"><li>Jangan mengandalkan warna saja untuk status.</li><li>Jangan menebak akun atau nominal finansial.</li><li>Jangan memaksa pengguna menggulir tabel lebar tanpa konteks.</li><li>Jangan menghapus audit, bukti, alasan, atau kontrol workflow.</li></ul></div>
        </section>

        <footer class="border-t border-slate-200 pt-5 text-xs leading-5 text-slate-500">Showcase ini hanya contoh visual. Data di dalamnya fiktif; tidak tersimpan dan tidak mengubah workflow. Referensi: <code>docs/design-system/</code>.</footer>
    </main>
</body>
</html>
