@php
    $user = auth()->user();
    $matchesActiveRoute = static function (array $link): bool {
        if (isset($link['resource'])) {
            return request()->routeIs('admin.master.*')
                && (string) request()->route()?->parameter('resource') === (string) $link['resource'];
        }

        return request()->routeIs(...$link['active']);
    };
    $primaryLinks = [
        ['label' => 'Beranda', 'route' => 'dashboard', 'icon' => 'home', 'active' => ['dashboard']],
    ];

    if ($user->can('transactions.review')) {
        $primaryLinks[] = ['label' => 'Pemeriksaan', 'route' => 'transactions.review-queue', 'icon' => 'clipboard', 'active' => ['transactions.review-queue']];
    }

    if ($user->can('transactions.view')) {
        $primaryLinks[] = ['label' => 'Transaksi', 'route' => 'transactions.index', 'icon' => 'receipt', 'active' => ['transactions.index', 'transactions.create', 'transactions.show', 'transactions.edit', 'transactions.corrections.*']];
    }

    if ($user->can('operational_advances.view') || $user->can('operational_advances.view_own')) {
        $primaryLinks[] = ['label' => 'Bon operasional', 'mobile' => 'Bon', 'route' => 'operational-advances.index', 'icon' => 'briefcase', 'active' => ['operational-advances.*']];
    }

    if ($user->can('reimbursements.view') || $user->can('reimbursements.view_own')) {
        $primaryLinks[] = ['label' => 'Reimburse', 'route' => 'reimbursements.index', 'icon' => 'receipt', 'active' => ['reimbursements.*']];
    }

    if ($user->can('cashflow.view')) {
        $primaryLinks[] = ['label' => 'Arus kas', 'route' => 'cashflow.index', 'icon' => 'wallet', 'active' => ['cashflow.*']];
    }

    if ($user->can('cashflow.view') || $user->can('transactions.view') || $user->can('operational_advances.report') || $user->can('operational_advances.view') || $user->can('operational_advances.view_own')) {
        $primaryLinks[] = ['label' => 'Laporan', 'route' => 'reports.financial', 'icon' => 'chart', 'active' => ['reports.*']];
    }

    $mobilePrimaryLinks = array_slice($primaryLinks, 0, 4);
    $mobileMoreLinks = array_slice($primaryLinks, 4);
    $mobileMoreIsActive = request()->routeIs('admin.*');

    foreach ($mobileMoreLinks as $link) {
        $mobileMoreIsActive = $mobileMoreIsActive || $matchesActiveRoute($link);
    }

    $settingsLinks = [];

    if ($user->can('users.view')) {
        $settingsLinks[] = ['label' => 'Pengguna', 'route' => route('admin.users.index'), 'icon' => 'users', 'active' => ['admin.users.*'], 'group' => 'Akses'];
    }

    if ($user->can('departments.view')) {
        $settingsLinks[] = ['label' => 'Unit kerja', 'route' => route('admin.departments.index'), 'icon' => 'building', 'active' => ['admin.departments.*'], 'group' => 'Akses'];
    }

    foreach ([
        'categories' => ['categories.view', 'Kategori'],
        'subcategories' => ['subcategories.view', 'Subkategori'],
        'activities' => ['activities.view', 'Kegiatan'],
        'vendors' => ['vendors.view', 'Vendor'],
        'cash-accounts' => ['cash_accounts.view', 'Akun kas'],
        'fund-sources' => ['fund_sources.view', 'Sumber dana'],
        'payment-methods' => ['payment_methods.view', 'Metode pembayaran'],
    ] as $resource => [$permission, $label]) {
        if ($user->can($permission)) {
            $settingsLinks[] = ['label' => $label, 'route' => route('admin.master.index', ['resource' => $resource]), 'icon' => 'database', 'active' => ['admin.master.*'], 'group' => 'Data master', 'resource' => $resource];
        }
    }

    if ($user->can('audit_logs.view')) {
        $settingsLinks[] = ['label' => 'Audit aktivitas', 'route' => route('admin.audit-logs.index'), 'icon' => 'history', 'active' => ['admin.audit-logs.*'], 'group' => 'Audit'];
    }

    $isTransactionEntry = request()->routeIs('transactions.create', 'transactions.edit', 'transactions.corrections.create');
    $hasQuickActions = $user->can('transactions.expense.create')
        || $user->can('transactions.income.create')
        || $user->can('transactions.transfer.create')
        || $user->can('operational_advances.create')
        || $user->can('reimbursements.create');
    $quickActions = [];

    foreach ([
        ['transactions.expense.create', 'Pengeluaran', 'transactions.create', ['type' => 'expense'], 'receipt'],
        ['transactions.income.create', 'Pemasukan', 'transactions.create', ['type' => 'income'], 'arrow-up-right'],
        ['transactions.transfer.create', 'Transfer antar akun', 'transactions.create', ['type' => 'transfer'], 'wallet'],
        ['operational_advances.create', 'Ajukan bon', 'operational-advances.create', [], 'briefcase'],
        ['reimbursements.create', 'Ajukan reimburse', 'reimbursements.create', [], 'receipt'],
    ] as [$permission, $label, $routeName, $routeParameters, $icon]) {
        if ($user->can($permission)) {
            $quickActions[] = ['label' => $label, 'route' => route($routeName, $routeParameters), 'icon' => $icon];
        }
    }

    $navLinkClass = 'app-nav-link';
    $mobileLinkClass = 'app-mobile-link';
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f6f8f6">
    <title>@yield('title', 'SpendCheck') · SpendCheck</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-brand-canvas font-sans text-slate-900 antialiased">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-menu focus:rounded-lg focus:bg-white focus:px-4 focus:py-3 focus:shadow-lg">Lewati ke konten</a>
    <div class="min-h-screen lg:flex">
        <aside class="hidden w-60 shrink-0 border-r border-slate-200/80 bg-white lg:sticky lg:top-0 lg:flex lg:h-screen lg:flex-col">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-5 py-6">
                <span class="flex size-10 items-center justify-center rounded-2xl bg-brand-800 text-white"><x-app-icon name="wallet" class="size-5" /></span>
                <span><span class="block text-lg font-semibold tracking-tight text-slate-950">SpendCheck</span><span class="mt-0.5 block text-xs text-slate-500">Keuangan operasional</span></span>
            </a>

            <nav aria-label="Navigasi utama" class="flex-1 space-y-1 overflow-y-auto px-3 pb-5">
                @foreach($primaryLinks as $link)
                    @php($active = $matchesActiveRoute($link))
                    <a href="{{ route($link['route']) }}" @if($active) aria-current="page" @endif class="{{ $navLinkClass }}">
                        <x-app-icon :name="$link['icon']" class="size-[1.125rem] shrink-0" />
                        <span>{{ $link['label'] }}</span>
                    </a>
                @endforeach

                @if(count($settingsLinks))
                    <div class="pt-5">
                        <p class="px-3 pb-2 text-[0.68rem] font-semibold uppercase tracking-[0.12em] text-slate-400">Pengaturan</p>
                        <details data-shell-menu class="group" @if(request()->routeIs('admin.*')) open @endif>
                            <summary @if(request()->routeIs('admin.*')) aria-current="page" @endif class="{{ $navLinkClass }} list-none cursor-pointer [&::-webkit-details-marker]:hidden">
                                <x-app-icon name="settings" class="size-[1.125rem] shrink-0" />
                                <span class="flex-1">Data & pengaturan</span>
                                <x-app-icon name="chevron" class="size-4 transition-transform group-open:rotate-180" />
                            </summary>
                            <div class="mt-1 space-y-1 border-l border-slate-200 py-1 pl-3 ml-5">
                                @php($currentGroup = null)
                                @foreach($settingsLinks as $link)
                                    @if($currentGroup !== $link['group'])
                                        @php($currentGroup = $link['group'])
                                        <p class="px-3 pb-1 pt-3 text-[0.65rem] font-medium uppercase tracking-[0.1em] text-slate-400">{{ $currentGroup }}</p>
                                    @endif
                                    @php($active = $matchesActiveRoute($link))
                                    <a href="{{ $link['route'] }}" @if($active) aria-current="page" @endif class="{{ $navLinkClass }} min-h-11 px-3 text-[0.8125rem]">
                                        <x-app-icon :name="$link['icon']" class="size-4 shrink-0" />
                                        <span>{{ $link['label'] }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </details>
                    </div>
                @endif
            </nav>

            <div class="border-t border-slate-100 px-4 py-4">
                <p class="truncate text-sm font-medium text-slate-800">{{ $user->name }}</p>
                <p class="mt-1 truncate text-xs text-slate-500">{{ $user->roles->pluck('display_name')->filter()->join(' · ') ?: 'Pengguna' }}</p>
            </div>
        </aside>

        <div class="min-w-0 flex-1">
            <header class="sticky top-0 z-sticky flex min-h-14 items-center justify-between border-b border-slate-200/80 bg-white/95 px-4 backdrop-blur sm:min-h-16 sm:px-6 lg:px-9">
                <div class="flex min-w-0 items-center gap-3 lg:hidden">
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-brand-800 text-white"><x-app-icon name="wallet" class="size-[1.125rem]" /></span>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold leading-5 text-slate-950">{{ $user->name }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $user->roles->pluck('display_name')->filter()->join(' · ') ?: 'Pengguna' }}</p>
                    </div>
                </div>
                <div class="hidden min-w-0 lg:block">
                    <p class="truncate text-sm font-medium text-slate-800">{{ $user->name }}</p>
                    <p class="truncate text-xs text-slate-500">{{ $user->roles->pluck('display_name')->filter()->join(' · ') ?: 'Pengguna' }}</p>
                </div>
                <div class="ml-auto flex items-center gap-3">
                    @if($hasQuickActions)
                        <details data-shell-menu class="relative hidden sm:block">
                            <summary aria-label="Tambah baru" class="app-quick-action list-none cursor-pointer [&::-webkit-details-marker]:hidden">
                                <x-app-icon name="plus" class="size-[1.125rem]" />
                                <span>Tambah</span>
                            </summary>
                            <div class="absolute right-0 top-full z-menu mt-2 w-60 rounded-2xl border border-slate-200 bg-white p-2 shadow-xl shadow-slate-950/10">
                                <p class="px-3 pb-2 pt-1 text-xs font-medium text-slate-500">Buat yang baru</p>
                                @foreach($quickActions as $action)
                                    <a href="{{ $action['route'] }}" class="app-quick-action-item"><x-app-icon :name="$action['icon']" class="size-[1.125rem] text-brand-700" /><span>{{ $action['label'] }}</span></a>
                                @endforeach
                            </div>
                        </details>
                    @endif
                    <form method="POST" action="{{ route('logout') }}" class="hidden sm:block">@csrf<button class="inline-flex min-h-11 items-center gap-2 rounded-xl px-3 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-950"><x-app-icon name="logout" class="size-4" /><span>Keluar</span></button></form>
                </div>
            </header>

            <main id="main-content" class="mx-auto w-full max-w-app px-4 pb-28 pt-6 sm:px-6 sm:pt-8 lg:px-9 lg:pb-10">
                @if(trim($__env->yieldContent('breadcrumb')) !== '')
                    <p class="mb-5 flex items-center gap-2 text-xs text-slate-500"><a href="{{ route('dashboard') }}" class="transition-colors hover:text-brand-800">Beranda</a><x-app-icon name="chevron" class="size-3 -rotate-90" /> <span class="truncate">@yield('breadcrumb')</span></p>
                @endif
                @if (session('status'))
                    <div role="status" class="mb-5 rounded-2xl bg-brand-50 px-4 py-3 text-sm text-brand-900">{{ session('status') }}</div>
                @endif
                @if ($errors->any())
                    <div role="alert" class="mb-5 rounded-2xl bg-danger-soft px-4 py-3 text-sm text-danger-text">{{ $errors->first() }}</div>
                @endif
                @yield('content')
            </main>
        </div>
    </div>

    @if(count($mobilePrimaryLinks) || count($mobileMoreLinks) || count($settingsLinks))
        <nav aria-label="Navigasi bawah" class="fixed inset-x-0 bottom-0 z-mobile-nav border-t border-slate-200/90 bg-white/95 px-2 pb-[max(env(safe-area-inset-bottom),0.35rem)] pt-1 backdrop-blur lg:hidden">
            <div class="app-mobile-nav-grid mx-auto grid max-w-lg gap-1" style="--mobile-nav-columns: {{ count($mobilePrimaryLinks) + 1 + ($hasQuickActions && ! $isTransactionEntry ? 1 : 0) }}; --mobile-nav-columns-tablet: {{ count($mobilePrimaryLinks) + 1 }}">
                @foreach($mobilePrimaryLinks as $link)
                    @php($active = $matchesActiveRoute($link))
                    <a href="{{ route($link['route']) }}" @if($active) aria-current="page" @endif class="{{ $mobileLinkClass }}">
                        <x-app-icon :name="$link['icon']" class="size-5" />
                        <span class="max-w-full truncate">{{ $link['mobile'] ?? $link['label'] }}</span>
                    </a>
                @endforeach
                @if($hasQuickActions && ! $isTransactionEntry)
                    <details data-shell-menu data-mobile-quick-action class="app-mobile-quick-action group relative">
                        <summary aria-label="Tambah baru" class="{{ $mobileLinkClass }} list-none cursor-pointer [&::-webkit-details-marker]:hidden">
                            <span class="flex size-9 items-center justify-center rounded-full bg-brand-800 text-white shadow-sm transition-colors group-open:bg-brand-900"><x-app-icon name="plus" class="size-5" /></span>
                            <span class="sr-only">Tambah</span>
                        </summary>
                        <div class="absolute bottom-full right-0 z-menu mb-2 max-h-[70vh] w-64 max-w-[calc(100vw-1rem)] overflow-y-auto rounded-2xl border border-slate-200 bg-white p-2 shadow-xl shadow-slate-950/10">
                            <p class="px-3 pb-2 pt-1 text-xs font-medium text-slate-500">Buat yang baru</p>
                            @foreach($quickActions as $action)
                                <a href="{{ $action['route'] }}" class="app-quick-action-item"><x-app-icon :name="$action['icon']" class="size-[1.125rem] text-brand-700" /><span>{{ $action['label'] }}</span></a>
                            @endforeach
                        </div>
                    </details>
                @endif
                <details data-shell-menu class="group relative">
                    <summary @if($mobileMoreIsActive) aria-current="page" @endif class="{{ $mobileLinkClass }} list-none cursor-pointer [&::-webkit-details-marker]:hidden">
                        <x-app-icon name="more" class="size-5" />
                        <span>Lainnya</span>
                    </summary>
                    <div class="absolute bottom-full right-0 mb-2 max-h-[70vh] w-72 max-w-[calc(100vw-1rem)] overflow-y-auto rounded-2xl border border-slate-200 bg-white p-2 shadow-xl shadow-slate-950/10">
                        <div class="px-3 pb-2 pt-2"><p class="truncate text-xs font-semibold text-slate-800">{{ $user->name }}</p><p class="mt-0.5 truncate text-[0.68rem] text-slate-500">{{ $user->roles->pluck('display_name')->filter()->join(' · ') ?: 'Pengguna' }}</p></div>
                        @foreach($mobileMoreLinks as $link)
                            @php($active = $matchesActiveRoute($link))
                            <a href="{{ route($link['route']) }}" @if($active) aria-current="page" @endif class="{{ $navLinkClass }}"><x-app-icon :name="$link['icon']" class="size-[1.125rem]" /><span>{{ $link['label'] }}</span></a>
                        @endforeach
                        @if(count($settingsLinks))
                            <p class="px-3 pb-1 pt-4 text-[0.68rem] font-semibold uppercase tracking-[0.12em] text-slate-400">Data & pengaturan</p>
                            @foreach($settingsLinks as $link)
                                @php($active = $matchesActiveRoute($link))
                                <a href="{{ $link['route'] }}" @if($active) aria-current="page" @endif class="{{ $navLinkClass }}"><x-app-icon :name="$link['icon']" class="size-[1.125rem]" /><span>{{ $link['label'] }}</span></a>
                            @endforeach
                        @endif
                        <div class="mt-2 border-t border-slate-100 pt-2 sm:hidden">
                            <form method="POST" action="{{ route('logout') }}">@csrf<button class="min-h-11 {{ $navLinkClass }} w-full"><x-app-icon name="logout" class="size-[1.125rem]" /><span>Keluar</span></button></form>
                        </div>
                    </div>
                </details>
            </div>
        </nav>
    @endif

    @stack('scripts')
</body>
</html>
