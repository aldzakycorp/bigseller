<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'BigSeller Financial & Order Processor')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Inter', 'sans-serif'] },
                    colors: {
                        brand: {
                            50: '#eef2ff', 100: '#e0e7ff', 500: '#6366f1',
                            600: '#4f46e5', 700: '#4338ca', 900: '#312e81'
                        }
                    }
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f8fafc; color: #0f172a; }
        .custom-scrollbar::-webkit-scrollbar { height: 10px; width: 8px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: #f1f5f9; border-radius: 6px; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 6px; }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
        .dropzone-active { border-color: #4f46e5 !important; background-color: #eef2ff !important; }
        .line-clamp-1 { display: -webkit-box; -webkit-line-clamp: 1; -webkit-box-orient: vertical; overflow: hidden; }
        details > summary { list-style: none; }
        details > summary::-webkit-details-marker { display: none; }
        details[open] .chevron { transform: rotate(180deg); }
        .chevron { transition: transform .2s ease; }
    </style>
    @stack('head')
</head>
<body class="min-h-screen">

    @if (session('preload_cache'))
        @php
            $preloadUrls = [
                route('dashboard'),
                route('bigseller.index'),
                route('ads.index'),
                route('stores.quick'),
                route('stores.all.order'),
                route('hpp.index'),
                route('settings.index'),
            ];
            foreach (($sidebarStores ?? collect()) as $s) {
                $preloadUrls[] = route('stores.show.order', ['store' => $s->slug]);
                $preloadUrls[] = route('stores.show.keuangan', ['store' => $s->slug]);
                $preloadUrls[] = route('stores.show.iklan', ['store' => $s->slug]);
            }
            $preloadUrls = array_values(array_unique($preloadUrls));
        @endphp
        <div id="appPreloadOverlay" class="fixed inset-0 z-[100] bg-slate-950/95 flex items-center justify-center p-6">
            <div class="w-full max-w-md text-center">
                <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-gradient-to-br from-indigo-500 to-indigo-700 shadow-xl shadow-indigo-900/40 mb-5">
                    <i class="fa-solid fa-boxes-stacked text-2xl text-white"></i>
                </div>
                <h2 class="text-xl font-extrabold text-white">Menyiapkan Data Aplikasi</h2>
                <p class="text-sm text-slate-400 mt-2">Sinkronisasi & download cache agar navigasi berikutnya lebih cepat.</p>

                <div class="mt-6 bg-white/10 rounded-full h-3 overflow-hidden border border-white/10">
                    <div id="preloadBar" class="h-full bg-gradient-to-r from-indigo-500 to-emerald-400 rounded-full transition-all duration-300" style="width: 0%"></div>
                </div>
                <div class="mt-3 flex items-center justify-between text-xs text-slate-300">
                    <span id="preloadLabel">Memulai sinkronisasi...</span>
                    <span id="preloadPercent" class="font-bold text-white">0%</span>
                </div>
                <p id="preloadDetail" class="mt-2 text-[11px] text-slate-500">0 / {{ count($preloadUrls) }} halaman</p>
            </div>
        </div>
        <script>
            window.__preloadPages = @json($preloadUrls);
        </script>
    @endif

    <div id="toastContainer" class="fixed bottom-5 right-5 z-[60] flex flex-col gap-2 max-w-sm w-full pointer-events-none px-4 sm:px-0"></div>

    <div id="sidebarBackdrop" class="fixed inset-0 bg-slate-900/60 z-40 hidden lg:hidden" onclick="toggleSidebar(false)"></div>

    <div class="flex min-h-screen">
        <aside id="sidebar" class="fixed inset-y-0 left-0 z-50 w-64 bg-slate-900 text-slate-100 flex flex-col -translate-x-full transition-transform duration-200 lg:translate-x-0 lg:sticky lg:top-0 lg:h-screen shrink-0">
            <div class="h-16 px-5 flex items-center justify-between border-b border-white/10 shrink-0">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-brand-500 to-indigo-700 flex items-center justify-center text-white shadow-md shadow-brand-500/30">
                        <i class="fa-solid fa-boxes-stacked"></i>
                    </div>
                    <div class="leading-tight">
                        <div class="text-sm font-bold tracking-tight">BigSeller</div>
                        <div class="text-[10px] text-slate-400 uppercase tracking-widest">Processor</div>
                    </div>
                </a>
                <button type="button" onclick="toggleSidebar(false)" class="lg:hidden w-8 h-8 rounded-lg text-slate-400 hover:text-white hover:bg-white/10">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            @php
                $sidebarStores = auth()->check()
                    ? \App\Models\Store::query()->orderBy('sort_order')->orderBy('id')->get()
                    : collect();

                $storeItems = $sidebarStores->map(function ($store) {
                    $icon = match (true) {
                        str_starts_with($store->slug, 'collection') => 'fa-store',
                        str_starts_with($store->slug, 'clothes') => 'fa-shirt',
                        str_starts_with($store->slug, 'hh') => 'fa-house',
                        default => 'fa-shop',
                    };

                    return [
                        'route' => 'stores.show.order',
                        'params' => ['store' => $store->slug],
                        'label' => $store->name,
                        'icon' => $icon,
                        'active' => request()->routeIs('stores.show.*') && optional(request()->route('store'))->id === $store->id,
                    ];
                })->values()->all();

                $storeItems[] = ['route' => 'stores.all.order', 'params' => [], 'label' => 'Semua Toko', 'icon' => 'fa-layer-group', 'active' => request()->routeIs('stores.all.*')];

                $navGroups = [
                    ['label' => 'Utama', 'items' => [
                        ['route' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'fa-chart-pie', 'active' => request()->routeIs('dashboard')],
                        ['route' => 'bigseller.index', 'label' => 'Upload BigSeller', 'icon' => 'fa-file-arrow-up', 'active' => request()->routeIs('bigseller.*')],
                        ['route' => 'ads.index', 'label' => 'Upload Iklan', 'icon' => 'fa-bullhorn', 'active' => request()->routeIs('ads.*')],
                    ]],
                    ['label' => 'Pesanan Kilat', 'items' => [
                        ['route' => 'stores.quick', 'label' => 'Pesanan Kilat', 'icon' => 'fa-bolt', 'active' => request()->routeIs('stores.quick')],
                    ]],
                    ['label' => 'Toko', 'items' => $storeItems],
                    ['label' => 'Pengaturan', 'items' => [
                        ['route' => 'settings.index', 'label' => 'Pengaturan Data', 'icon' => 'fa-gear', 'active' => request()->routeIs('settings.*')],
                        ['route' => 'hpp.index', 'label' => 'Database HPP', 'icon' => 'fa-database', 'active' => request()->routeIs('hpp.*')],
                        ['route' => 'formula', 'label' => 'Rumus Excel', 'icon' => 'fa-code-branch', 'active' => request()->routeIs('formula')],
                    ]],
                ];
            @endphp

            <nav class="flex-1 overflow-y-auto custom-scrollbar px-3 py-4 space-y-5">
                @foreach ($navGroups as $group)
                    <div>
                        <p class="px-3 mb-1.5 text-[10px] font-bold uppercase tracking-widest text-slate-500">{{ $group['label'] }}</p>
                        <div class="space-y-1">
                            @foreach ($group['items'] as $item)
                                <a href="{{ route($item['route'], $item['params'] ?? []) }}" class="group flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-colors {{ $item['active'] ? 'bg-white/10 text-white shadow-inner' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                                    <span class="w-7 h-7 rounded-lg flex items-center justify-center text-xs {{ $item['active'] ? 'bg-brand-500 text-white' : 'bg-white/5 text-slate-400 group-hover:text-brand-300' }}">
                                        <i class="fa-solid {{ $item['icon'] }}"></i>
                                    </span>
                                    <span class="truncate">{{ $item['label'] }}</span>
                                    @if ($item['active'])
                                        <span class="ml-auto w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </nav>

            <div class="p-4 border-t border-white/10 text-[11px] text-slate-400">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-server text-emerald-400"></i>
                        <span>MySQL tersimpan otomatis</span>
                    </div>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" title="Logout" class="w-8 h-8 rounded-lg bg-white/5 hover:bg-rose-500/20 hover:text-rose-400 text-slate-500 flex items-center justify-center transition">
                            <i class="fa-solid fa-right-from-bracket text-sm"></i>
                        </button>
                    </form>
                </div>
                <div class="mt-1 text-slate-500">Laravel + Chart.js</div>
            </div>
        </aside>

        <div class="flex-1 min-w-0 flex flex-col">
            <header class="bg-white border-b border-slate-200 sticky top-0 z-30 lg:hidden">
                <div class="px-4 py-3 flex items-center justify-between gap-3">
                    <button type="button" onclick="toggleSidebar(true)" class="w-10 h-10 rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200 flex items-center justify-center">
                        <i class="fa-solid fa-bars"></i>
                    </button>
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-brand-600 to-indigo-800 flex items-center justify-center text-white">
                            <i class="fa-solid fa-boxes-stacked text-sm"></i>
                        </div>
                        <span class="text-sm font-bold text-slate-900">BigSeller Processor</span>
                    </div>
                    <a href="{{ route('bigseller.index') }}" class="w-10 h-10 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center" title="Upload BigSeller">
                        <i class="fa-solid fa-upload"></i>
                    </a>
                </div>
            </header>

            <header class="hidden lg:flex bg-white/90 backdrop-blur border-b border-slate-200 sticky top-0 z-30">
                <div class="w-full px-6 xl:px-8 py-3 flex items-center justify-between gap-4">
                    @php
                        $currentStore = request()->route('store');
                        $currentStoreName = $currentStore instanceof \App\Models\Store ? $currentStore->name : null;

                        $pageTitle = match (true) {
                            request()->routeIs('dashboard') => 'Dashboard & Tabel Kalkulasi',
                            request()->routeIs('bigseller.*') => 'Upload Data BigSeller',
                            request()->routeIs('ads.*') => 'Manajemen Iklan Toko',
                            request()->routeIs('stores.quick') => 'Pesanan Kilat',
                            request()->routeIs('stores.show.order') => 'Order Toko '.$currentStoreName,
                            request()->routeIs('stores.show.iklan') => 'Iklan Toko '.$currentStoreName,
                            request()->routeIs('stores.show.keuangan') => 'Keuangan Toko '.$currentStoreName,
                            request()->routeIs('stores.show.saldo') => 'Saldo Toko '.$currentStoreName,
                            request()->routeIs('stores.show.saldo_cair') => 'Saldo Cair Toko '.$currentStoreName,
                            request()->routeIs('stores.clothes.order', 'stores.clothes') => 'Order Toko Clothes',
                            request()->routeIs('stores.clothes.iklan') => 'Iklan Toko Clothes',
                            request()->routeIs('stores.clothes.keuangan') => 'Keuangan Toko Clothes',
                            request()->routeIs('stores.clothes.saldo') => 'Saldo Toko Clothes',
                            request()->routeIs('stores.clothes.saldo_cair') => 'Saldo Cair Toko Clothes',
                            request()->routeIs('stores.collection.order', 'stores.collection') => 'Order Toko Collection',
                            request()->routeIs('stores.collection.iklan') => 'Iklan Toko Collection',
                            request()->routeIs('stores.collection.keuangan') => 'Keuangan Toko Collection',
                            request()->routeIs('stores.collection.saldo') => 'Saldo Toko Collection',
                            request()->routeIs('stores.collection.saldo_cair') => 'Saldo Cair Toko Collection',
                            request()->routeIs('stores.hnh.order', 'stores.hnh') => 'Order Toko H&H',
                            request()->routeIs('stores.hnh.iklan') => 'Iklan Toko H&H',
                            request()->routeIs('stores.hnh.keuangan') => 'Keuangan Toko H&H',
                            request()->routeIs('stores.hnh.saldo') => 'Saldo Toko H&H',
                            request()->routeIs('stores.hnh.saldo_cair') => 'Saldo Cair Toko H&H',
                            request()->routeIs('stores.all.order') => 'Order Semua Toko',
                            request()->routeIs('stores.all.iklan') => 'Iklan Semua Toko',
                            request()->routeIs('stores.all.keuangan') => 'Keuangan Semua Toko',
                            request()->routeIs('stores.all.saldo') => 'Saldo Semua Toko',
                            request()->routeIs('stores.all.saldo_cair') => 'Saldo Cair Semua Toko',
                            request()->routeIs('hpp.*') => 'Database HPP',
                            request()->routeIs('formula') => 'Referensi Rumus Excel',
                            request()->routeIs('settings.*') => 'Pengaturan',
                            default => 'BigSeller Processor',
                        };
                    @endphp
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-widest text-slate-400">BigSeller Processor</p>
                        <h1 id="pageTitle" class="text-sm font-bold text-slate-900">{{ $pageTitle }}</h1>
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('bigseller.index') }}" class="px-3 py-2 rounded-xl text-xs font-semibold bg-brand-50 text-brand-700 hover:bg-brand-100 transition flex items-center gap-1.5">
                            <i class="fa-solid fa-file-arrow-up"></i> Upload BigSeller
                        </a>
                        <a href="{{ route('ads.index') }}" class="px-3 py-2 rounded-xl text-xs font-semibold bg-fuchsia-50 text-fuchsia-700 hover:bg-fuchsia-100 transition flex items-center gap-1.5">
                            <i class="fa-solid fa-bullhorn"></i> Upload Iklan
                        </a>
                        @auth
                        <div class="flex items-center gap-2 pl-2 border-l border-slate-200">
                            <span class="text-xs text-slate-500 hidden xl:block">{{ auth()->user()->name }}</span>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" title="Logout" class="w-8 h-8 rounded-xl bg-slate-100 hover:bg-rose-100 hover:text-rose-600 text-slate-600 flex items-center justify-center transition text-xs">
                                    <i class="fa-solid fa-right-from-bracket"></i>
                                </button>
                            </form>
                        </div>
                        @endauth
                    </div>
                </div>
            </header>

            <main id="appMain" class="flex-1 w-full px-4 sm:px-6 lg:px-8 py-6" data-page-url="{{ request()->fullUrl() }}">
                <div class="max-w-[1600px] mx-auto">
                    @yield('content')
                </div>
            </main>

            <footer class="bg-white border-t border-slate-200 mt-8 py-4">
                <div class="w-full px-4 sm:px-6 lg:px-8 flex flex-wrap items-center justify-between gap-3 text-xs text-slate-500">
                    <div>
                        <strong>BigSeller Financial & Order Processor</strong> — Laravel + MySQL
                    </div>
                    <div class="flex items-center gap-4">
                        <span><i class="fa-solid fa-server text-emerald-600 mr-1"></i>Data tersimpan di database MySQL</span>
                    </div>
                </div>
            </footer>
        </div>
    </div>

    <script>
        window.csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        function toggleSidebar(open) {
            const sidebar = document.getElementById('sidebar');
            const backdrop = document.getElementById('sidebarBackdrop');
            if (open) {
                sidebar.classList.remove('-translate-x-full');
                backdrop.classList.remove('hidden');
            } else {
                sidebar.classList.add('-translate-x-full');
                backdrop.classList.add('hidden');
            }
        }

        function showToast(message, type = 'info') {
            const container = document.getElementById('toastContainer');
            const colors = {
                success: 'bg-emerald-600 text-white',
                error: 'bg-rose-600 text-white',
                warning: 'bg-amber-500 text-white',
                info: 'bg-slate-800 text-white'
            };
            const icons = {
                success: 'fa-circle-check', error: 'fa-circle-xmark',
                warning: 'fa-triangle-exclamation', info: 'fa-circle-info'
            };
            const toast = document.createElement('div');
            toast.className = `pointer-events-auto flex items-center gap-2.5 px-4 py-3 rounded-xl shadow-lg text-xs font-semibold transition-all duration-300 ${colors[type] || colors.info}`;
            toast.innerHTML = `<i class="fa-solid ${icons[type] || icons.info} text-sm shrink-0"></i><span class="leading-snug"></span>`;
            toast.querySelector('span').textContent = message;
            container.appendChild(toast);
            setTimeout(() => {
                toast.style.opacity = '0';
                setTimeout(() => toast.remove(), 300);
            }, 4200);
        }

        async function sendJson(url, method, payload) {
            const response = await fetch(url, {
                method,
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': window.csrfToken,
                },
                body: JSON.stringify(payload),
            });
            if (!response.ok) {
                throw new Error('Request gagal (' + response.status + ')');
            }
            return response.json();
        }

        @if (session('success'))
            showToast(@json(session('success')), 'success');
        @endif
        @if (session('error'))
            showToast(@json(session('error')), 'error');
        @endif
        @if ($errors->any())
            showToast(@json($errors->first()), 'error');
        @endif
    </script>
    <div id="pageScripts" data-page-url="{{ request()->fullUrl() }}">
        @stack('scripts')
    </div>
    <script src="{{ asset('js/perf-cache.js') }}"></script>
    @if (session('preload_cache'))
    <script>
        (async function () {
            const urls = Array.isArray(window.__preloadPages) ? window.__preloadPages : [];
            const bar = document.getElementById('preloadBar');
            const label = document.getElementById('preloadLabel');
            const percent = document.getElementById('preloadPercent');
            const detail = document.getElementById('preloadDetail');
            const overlay = document.getElementById('appPreloadOverlay');
            const total = urls.length || 1;
            let done = 0;

            function setProgress(text) {
                const pct = Math.round((done / total) * 100);
                if (bar) bar.style.width = pct + '%';
                if (percent) percent.textContent = pct + '%';
                if (label && text) label.textContent = text;
                if (detail) detail.textContent = done + ' / ' + total + ' halaman';
            }

            function cacheKey(url) {
                try {
                    const u = new URL(url, window.location.origin);
                    u.hash = '';
                    return 'bs:page:' + u.pathname + u.search;
                } catch { return null; }
            }

            function fetchWithTimeout(url, options = {}, ms = 15000) {
                const controller = new AbortController();
                const timer = setTimeout(() => controller.abort(), ms);
                return fetch(url, { ...options, signal: controller.signal }).finally(() => clearTimeout(timer));
            }

            async function fetchAndCache(url) {
                const target = new URL(url, window.location.origin);
                const res = await fetchWithTimeout(target.pathname + target.search, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                    credentials: 'same-origin'
                }, 15000);
                if (!res.ok) throw new Error('HTTP ' + res.status);
                const html = await res.text();
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const main = doc.getElementById('appMain');
                const scripts = doc.getElementById('pageScripts');
                const title = doc.getElementById('pageTitle');
                if (!main) return;
                const payload = {
                    url: target.pathname + target.search,
                    title: doc.title || document.title,
                    pageTitle: title ? title.textContent : '',
                    mainHtml: main.innerHTML,
                    scriptsHtml: scripts ? scripts.innerHTML : '',
                    ts: Date.now()
                };
                const k = cacheKey(url);
                if (k) {
                    try { localStorage.setItem(k, JSON.stringify(payload)); } catch {}
                }
            }

            try {
                setProgress('Sinkronisasi data...');
                let serverVersion = '';
                // Sinkronisasi versi/data awal
                try {
                    const v = await fetchWithTimeout('/api/sync/version', { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' }, 10000);
                    if (v.ok) {
                        const data = await v.json();
                        serverVersion = data.version || '';
                    }
                } catch {}

                const localVersion = localStorage.getItem('bs:sync:version') || '';
                const hasCache = urls.some((url) => {
                    try {
                        const u = new URL(url, window.location.origin);
                        return !!localStorage.getItem('bs:page:' + u.pathname + u.search);
                    } catch { return false; }
                });

                // Jika cache browser sudah ada dan versi sama, lewati download ulang
                if (serverVersion && localVersion && serverVersion === localVersion && hasCache) {
                    done = total;
                    setProgress('Cache browser sudah siap...');
                    if (bar) bar.style.width = '100%';
                    if (percent) percent.textContent = '100%';
                    if (detail) detail.textContent = total + ' / ' + total + ' halaman';
                } else {
                    if (serverVersion) localStorage.setItem('bs:sync:version', serverVersion);

                    // Prefetch halaman penting secara berurutan (stabil)
                    for (const url of urls) {
                        const labelText = 'Memuat cache: ' + (new URL(url, window.location.origin).pathname);
                        setProgress(labelText);
                        try { await fetchAndCache(url); } catch {}
                        done++;
                        setProgress(labelText);
                    }
                }

                setProgress('Selesai. Menyiapkan dashboard...');
                if (bar) bar.style.width = '100%';
                if (percent) percent.textContent = '100%';
                if (detail) detail.textContent = total + ' / ' + total + ' halaman';

                try {
                    await fetch('{{ route('preload.done') }}', {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': window.csrfToken, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin'
                    });
                } catch {}
            } finally {
                setTimeout(() => { if (overlay) overlay.style.display = 'none'; }, 350);
            }
        })();
    </script>
    @endif
</body>
</html>
