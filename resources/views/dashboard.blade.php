@extends('layouts.app')

@section('title', 'Dashboard HPP & Omset — BigSeller Processor')

@php
    use App\Support\Format;
    $totals = $stats['totals'];
    $storeStats = $stats['storeStats'];
    $byModel = $stats['byModel'];
    $bySize = $stats['bySize'];
    $showAll = request('all') === '1';
    $matchedCount = $totals['activeRows'] - $totals['missingHppRows'];
    $roas = $totals['roas'];
    $tabQuery = request()->query();
    unset($tabQuery['page']);
@endphp

@section('content')
<div class="space-y-6">

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 space-y-2.5">
        <div class="flex items-center gap-3">
            <span class="w-12 shrink-0 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                <i class="fa-solid fa-store mr-1 text-slate-400"></i>Toko
            </span>
            <div class="flex gap-1.5 overflow-x-auto pb-0.5">
                <a href="{{ route('dashboard', array_merge($tabQuery, ['store' => 'ALL'])) }}"
                   class="px-3 py-1.5 rounded-lg text-xs font-semibold whitespace-nowrap transition {{ $filters['store'] === 'ALL' ? 'bg-brand-600 text-white shadow-sm' : 'bg-white border border-slate-200 text-slate-600 hover:border-brand-300 hover:text-brand-700' }}">
                    Semua Toko
                </a>
                @foreach ($stores as $store)
                    <a href="{{ route('dashboard', array_merge($tabQuery, ['store' => $store->slug])) }}"
                       class="px-3 py-1.5 rounded-lg text-xs font-semibold whitespace-nowrap transition {{ $filters['store'] === $store->slug ? 'bg-brand-600 text-white shadow-sm' : 'bg-white border border-slate-200 text-slate-600 hover:border-brand-300 hover:text-brand-700' }}">
                        {{ $store->name }}
                    </a>
                @endforeach
            </div>
        </div>

        <div class="flex items-center gap-3">
            <span class="w-12 shrink-0 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                <i class="fa-solid fa-calendar-days mr-1 text-slate-400"></i>Bulan
            </span>
            <div class="flex gap-1.5 overflow-x-auto pb-0.5">
                <a href="{{ route('dashboard', array_merge($tabQuery, ['month' => 'ALL'])) }}"
                   class="px-3 py-1.5 rounded-lg text-xs font-semibold whitespace-nowrap transition {{ $filters['month'] === 'ALL' ? 'bg-indigo-600 text-white shadow-sm' : 'bg-white border border-slate-200 text-slate-600 hover:border-indigo-300 hover:text-indigo-700' }}">
                    Semua Bulan
                </a>
                @foreach ($availableMonths as $mk)
                    @php
                        [$y, $m] = explode('-', $mk);
                        $bulanArr = ['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
                        $label = ($bulanArr[(int)$m] ?? $m) . ' ' . $y;
                    @endphp
                    <a href="{{ route('dashboard', array_merge($tabQuery, ['month' => $mk])) }}"
                       class="px-3 py-1.5 rounded-lg text-xs font-semibold whitespace-nowrap transition {{ $filters['month'] === $mk ? 'bg-indigo-600 text-white shadow-sm' : 'bg-white border border-slate-200 text-slate-600 hover:border-indigo-300 hover:text-indigo-700' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </div>

        <form action="{{ route('dashboard') }}" method="GET" class="flex flex-wrap items-center gap-3">
            <input type="hidden" name="store" value="{{ $filters['store'] }}">
            <input type="hidden" name="month" value="{{ $filters['month'] }}">
            <input type="hidden" name="q" value="{{ $filters['q'] }}">
            <input type="hidden" name="model" value="{{ $filters['model'] }}">
            <input type="hidden" name="size" value="{{ $filters['size'] }}">
            <input type="hidden" name="status" value="{{ $filters['status'] }}">
            <input type="hidden" name="page_size" value="{{ $filters['page_size'] }}">
            <span class="w-12 shrink-0 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                <i class="fa-solid fa-calendar mr-1 text-slate-400"></i>Tanggal
            </span>
            <div class="flex flex-wrap items-center gap-2">
                <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs bg-white focus:outline-none focus:border-indigo-500">
                <span class="text-xs text-slate-400">s/d</span>
                <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs bg-white focus:outline-none focus:border-indigo-500">
                <button type="submit" class="px-3 py-1.5 rounded-lg bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700 transition">
                    <i class="fa-solid fa-filter mr-1"></i> Terapkan
                </button>
                @if (($filters['date_from'] ?? '') !== '' || ($filters['date_to'] ?? '') !== '')
                    <a href="{{ route('dashboard', array_merge(request()->except(['date_from', 'date_to', 'page']), [])) }}" class="px-3 py-1.5 rounded-lg bg-slate-100 text-slate-700 text-xs font-semibold hover:bg-slate-200 transition">
                        Reset Tanggal
                    </a>
                @endif
            </div>
        </form>
    </div>

    @if ($totals['missingHppRows'] > 0)
        <div class="bg-amber-50 border border-amber-300 rounded-2xl p-4 flex flex-wrap items-center justify-between gap-4 shadow-sm">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-triangle-exclamation text-lg"></i>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-amber-900">Perhatian: Ada {{ Format::number($totals['missingHppRows']) }} baris pesanan aktif yang HPP-nya tidak terdeteksi!</h3>
                    <p class="text-xs text-amber-700 mt-0.5">Biasanya karena Nama Produk/SKU tidak mengandung kata kunci model (Hoodie/Sweater/Pendek/Panjang) atau variasi ukuran tidak standar. Anda bisa memilih Model & Size langsung pada tabel di bawah.</p>
                </div>
            </div>
            <a href="{{ route('dashboard', array_merge(request()->query(), ['status' => 'MISSING_HPP'])) }}" class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold transition shadow-sm shrink-0">
                <i class="fa-solid fa-filter mr-1.5"></i> Tampilkan Baris Bermasalah
            </a>
        </div>
    @endif

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between text-slate-400 mb-1.5">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Dana Kotor</span>
                <i class="fa-solid fa-coins text-indigo-500 bg-indigo-50 p-2 rounded-lg text-xs"></i>
            </div>
            <div class="text-base sm:text-lg font-extrabold text-slate-900">{{ Format::rupiah($totals['gross']) }}</div>
            <div class="mt-1.5 flex items-center justify-between text-[11px] text-slate-500">
                @include('partials.stat-comparison', ['comparison' => $comparison, 'metricKey' => 'gross'])
                <span class="font-semibold text-indigo-600">{{ Format::number($totals['activeRows']) }} aktif</span>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between text-slate-400 mb-1.5">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Potongan Admin</span>
                <i class="fa-solid fa-percent text-rose-500 bg-rose-50 p-2 rounded-lg text-xs"></i>
            </div>
            <div class="text-base sm:text-lg font-extrabold text-rose-600">{{ Format::rupiah($totals['admin']) }}</div>
            <div class="mt-1.5 flex items-center justify-between text-[11px] text-slate-500">
                @include('partials.stat-comparison', ['comparison' => $comparison, 'metricKey' => 'admin'])
                <span class="font-semibold text-rose-600">{{ number_format($totals['adminPct'], 1) }}%</span>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between text-slate-400 mb-1.5">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Pelepasan Dana</span>
                <i class="fa-solid fa-wallet text-sky-500 bg-sky-50 p-2 rounded-lg text-xs"></i>
            </div>
            <div class="text-base sm:text-lg font-extrabold text-sky-700">{{ Format::rupiah($totals['release']) }}</div>
            <div class="mt-1.5 flex items-center justify-between text-[11px] text-slate-500">
                @include('partials.stat-comparison', ['comparison' => $comparison, 'metricKey' => 'release'])
                <span class="font-medium text-sky-600">Dana Cair</span>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between text-slate-400 mb-1.5">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Modal HPP</span>
                <i class="fa-solid fa-shirt text-amber-600 bg-amber-50 p-2 rounded-lg text-xs"></i>
            </div>
            <div class="text-base sm:text-lg font-extrabold text-amber-700">{{ Format::rupiah($totals['hpp']) }}</div>
            <div class="mt-1.5 flex items-center justify-between text-[11px] text-slate-500">
                @include('partials.stat-comparison', ['comparison' => $comparison, 'metricKey' => 'hpp'])
                <span class="font-semibold text-amber-700">{{ Format::number($matchedCount) }}/{{ Format::number($totals['activeRows']) }} ({{ number_format($totals['matchedPct'], 0) }}%)</span>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-4 border border-emerald-200 shadow-sm">
            <div class="flex items-center justify-between mb-1.5">
                <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Omset (Sblm Iklan)</span>
                <i class="fa-solid fa-chart-line text-emerald-600 bg-emerald-50 p-2 rounded-lg text-xs"></i>
            </div>
            <div class="text-base sm:text-lg font-extrabold text-emerald-700">{{ Format::rupiah($totals['profit']) }}</div>
            <div class="mt-1.5 flex items-center justify-between text-[11px] text-slate-500">
                @include('partials.stat-comparison', ['comparison' => $comparison, 'metricKey' => 'profit'])
                <span class="px-1.5 py-0.5 rounded bg-emerald-100 font-bold text-emerald-800">Margin {{ number_format($totals['marginPct'], 1) }}%</span>
            </div>
        </div>

        <a href="{{ route('ads.index') }}" class="bg-white rounded-2xl p-4 border border-fuchsia-200 shadow-sm hover:border-fuchsia-400 transition">
            <div class="flex items-center justify-between mb-1.5">
                <span class="text-[11px] font-bold uppercase tracking-wider text-fuchsia-700">Total Biaya Iklan</span>
                <i class="fa-solid fa-bullhorn text-fuchsia-600 bg-fuchsia-50 p-2 rounded-lg text-xs"></i>
            </div>
            <div class="text-base sm:text-lg font-extrabold text-fuchsia-700">{{ Format::rupiah($totals['adsSpend']) }}</div>
            <div class="mt-1.5 flex items-center justify-between text-[11px] text-slate-500">
                @include('partials.stat-comparison', ['comparison' => $comparison, 'metricKey' => 'adsSpend'])
                <span class="px-1.5 py-0.5 rounded bg-fuchsia-100 font-bold text-fuchsia-800">ROAS {{ number_format($roas, 1) }}x</span>
            </div>
        </a>

        <div class="bg-white rounded-2xl p-4 border border-cyan-200 shadow-sm">
            <div class="flex items-center justify-between mb-1.5">
                <span class="text-[11px] font-bold uppercase tracking-wider text-cyan-700">Saldo Rekening</span>
                <i class="fa-solid fa-building-columns text-cyan-600 bg-cyan-50 p-2 rounded-lg text-xs"></i>
            </div>
            <div class="text-base sm:text-lg font-extrabold text-cyan-700">{{ Format::rupiah($totals['saldoRekening']) }}</div>
            <div class="mt-1.5 flex items-center justify-between text-[11px] text-slate-500">
                @include('partials.stat-comparison', ['comparison' => $comparison, 'metricKey' => 'saldoRekening'])
                <span class="px-1.5 py-0.5 rounded bg-cyan-100 font-bold text-cyan-800">Pelepasan - Iklan</span>
            </div>
        </div>

        <div class="bg-gradient-to-br from-emerald-600 via-teal-700 to-slate-900 rounded-2xl p-4 text-white shadow-md shadow-emerald-600/15">
            <div class="flex items-center justify-between mb-1.5">
                <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-100">Net Profit (Final)</span>
                <i class="fa-solid fa-sack-dollar text-emerald-200 bg-white/15 p-2 rounded-lg text-xs"></i>
            </div>
            <div class="text-base sm:text-lg font-extrabold text-white">{{ Format::rupiah($totals['netAfterAds']) }}</div>
            <div class="mt-1.5 flex items-center justify-between text-[11px] text-emerald-100">
                @include('partials.stat-comparison', ['comparison' => $comparison, 'metricKey' => 'netAfterAds', 'dark' => true])
                <span class="px-1.5 py-0.5 rounded bg-white/20 font-bold text-white">Net {{ number_format($totals['netMarginPct'], 1) }}%</span>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-fuchsia-600"></span>
                <h3 class="text-xs sm:text-sm font-bold text-slate-900 uppercase tracking-wider">Perbandingan Performa Toko & Biaya Iklan</h3>
            </div>
            <div class="flex items-center gap-3 text-xs text-slate-500">
                <span>Total Terjual: <strong class="text-slate-800">{{ Format::number($totals['pcs']) }} Pcs</strong> ({{ Format::number($totals['uniqueOrders']) }} Pesanan)</span>
                <span>•</span>
                <span>Batal: <strong class="text-rose-600">{{ Format::number($totals['cancelledRows']) }} Baris</strong></span>
            </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3.5">
            @foreach ($storeStats as $storeName => $st)
                    @php
                        $badgeClasses = [
                            'bg-indigo-100 text-indigo-800 border-indigo-200',
                            'bg-emerald-100 text-emerald-800 border-emerald-200',
                            'bg-amber-100 text-amber-800 border-amber-200',
                            'bg-sky-100 text-sky-800 border-sky-200',
                        ];
                        $badge = $badgeClasses[$loop->index % count($badgeClasses)];
                        $storeModel = $stores->firstWhere('name', $storeName);
                        $csvTag = $storeModel ? ($storeModel->bigseller_name ?: $storeModel->name) : 'Toko Lain';
                    @endphp
                    <div class="rounded-xl border border-slate-200 p-3.5 bg-slate-50/70 hover:bg-white transition">
                        <div class="flex items-center justify-between mb-2.5">
                            <div class="flex items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-lg text-xs font-extrabold border {{ $badge }}">{{ $storeName }}</span>
                                <span class="text-[11px] font-mono text-slate-400">{{ $csvTag }}</span>
                            </div>
                            <span class="text-[11px] font-semibold text-slate-500">{{ Format::number($st['pcs']) }} Pcs ({{ Format::number($st['orders']) }} Pesanan)</span>
                        </div>
                        <div class="grid grid-cols-3 gap-2 text-xs">
                            <div class="bg-white p-2 rounded-lg border border-slate-200/80">
                                <span class="text-[10px] text-slate-400 block">Omset (Sblm Iklan)</span>
                                <span class="font-bold text-slate-800">{{ Format::rupiah($st['omset']) }}</span>
                            </div>
                            <div class="bg-white p-2 rounded-lg border border-fuchsia-200/80">
                                <span class="text-[10px] text-fuchsia-600 font-semibold block">Iklan (ROAS {{ $st['roas'] !== null ? number_format($st['roas'], 1).'x' : '-' }})</span>
                                <span class="font-bold text-fuchsia-700">-{{ Format::rupiah($st['ads']) }}</span>
                            </div>
                            <div class="bg-emerald-50/80 p-2 rounded-lg border border-emerald-200">
                                <span class="text-[10px] text-emerald-700 font-semibold block">Net Profit Toko</span>
                                <span class="font-extrabold {{ $st['netAfterAds'] >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">{{ Format::rupiah($st['netAfterAds']) }}</span>
                            </div>
                        </div>
                    </div>
            @endforeach
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-800">Pelepasan Dana vs HPP vs Omset per Model</h3>
                    <p class="text-[11px] text-slate-500">Berdasarkan kolom Fix Model (T)</p>
                </div>
                <span class="text-xs font-semibold text-brand-600 bg-brand-50 px-2 py-1 rounded-lg">Rp</span>
            </div>
            <div class="h-60 relative"><canvas id="chartByModel"></canvas></div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-800">Distribusi Penjualan per Ukuran (Pcs)</h3>
                    <p class="text-[11px] text-slate-500">Berdasarkan deteksi otomatis Size (U)</p>
                </div>
                <span class="text-xs font-semibold text-purple-600 bg-purple-50 px-2 py-1 rounded-lg">Qty Isi</span>
            </div>
            <div class="h-60 relative"><canvas id="chartBySize"></canvas></div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-800">Omset vs Iklan vs Net Profit per Toko</h3>
                    <p class="text-[11px] text-slate-500">Integrasi Seluruh Toko</p>
                </div>
                <span class="text-xs font-semibold text-fuchsia-600 bg-fuchsia-50 px-2 py-1 rounded-lg">Multi-Toko</span>
            </div>
            <div class="h-60 relative"><canvas id="chartByStore"></canvas></div>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <form action="{{ route('dashboard') }}" method="GET" class="p-4 border-b border-slate-200 space-y-3" id="filterForm">
            <input type="hidden" name="store" value="{{ $filters['store'] }}">
            <input type="hidden" name="month" value="{{ $filters['month'] }}">
            <input type="hidden" name="date_from" value="{{ $filters['date_from'] ?? '' }}">
            <input type="hidden" name="date_to" value="{{ $filters['date_to'] ?? '' }}">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <h2 class="text-base font-bold text-slate-900">Tabel Kalkulasi Pesanan BigSeller</h2>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-brand-100 text-brand-700">{{ Format::number($orders->total()) }} Baris</span>
                </div>
                <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 bg-slate-100 px-3 py-1.5 rounded-xl cursor-pointer select-none">
                    <input type="checkbox" name="all" value="1" onchange="this.form.submit()" @checked($showAll) class="rounded text-brand-600">
                    <span>Tampilkan Semua 28 Kolom (A s/d AB)</span>
                </label>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-2.5">
                <div class="lg:col-span-2 relative">
                    <i class="fa-solid fa-magnifying-glass text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 text-xs"></i>
                    <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Cari No. Pesanan, SKU, Produk, Warna..." class="w-full pl-8 pr-3 py-2 rounded-xl border border-slate-200 text-xs focus:outline-none focus:border-brand-500">
                </div>

                <select name="model" onchange="this.form.submit()" class="px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white focus:outline-none focus:border-brand-500">
                    <option value="ALL">Semua Fix Model</option>
                    @foreach ($models as $model)
                        <option value="{{ $model }}" @selected($filters['model'] === $model)>{{ $model }}</option>
                    @endforeach
                </select>

                <select name="size" onchange="this.form.submit()" class="px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white focus:outline-none focus:border-brand-500">
                    <option value="ALL">Semua Ukuran (Size)</option>
                    @foreach ($sizes as $size)
                        <option value="{{ $size }}" @selected($filters['size'] === $size)>{{ $size }}</option>
                    @endforeach
                </select>

                <select name="status" onchange="this.form.submit()" class="px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white focus:outline-none focus:border-brand-500 font-medium">
                    <option value="ALL" @selected($filters['status'] === 'ALL')>Semua Status Baris</option>
                    <option value="ACTIVE" @selected($filters['status'] === 'ACTIVE')>Hanya Pesanan Aktif</option>
                    <option value="MISSING_HPP" @selected($filters['status'] === 'MISSING_HPP')>HPP Kosong / Tidak Terdeteksi</option>
                    <option value="CANCELLED" @selected($filters['status'] === 'CANCELLED')>Dibatalkan (Cancellation)</option>
                    <option value="MULTI_ORDER" @selected($filters['status'] === 'MULTI_ORDER')>Nomor Pesanan Ganda (&gt;1 Baris)</option>
                </select>
            </div>
            <div class="flex items-center justify-end gap-2">
                <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-800 text-white text-xs font-semibold hover:bg-slate-700">
                    <i class="fa-solid fa-magnifying-glass mr-1"></i> Terapkan Filter
                </button>
                @if (array_filter($filters, fn($v) => $v !== 'ALL' && $v !== '' && $v !== 50))
                    <a href="{{ route('dashboard') }}" class="px-3 py-1.5 rounded-lg bg-slate-100 text-slate-700 text-xs font-semibold hover:bg-slate-200">
                        <i class="fa-solid fa-xmark mr-1"></i> Reset
                    </a>
                @endif
            </div>
        </form>

        <div class="overflow-x-auto custom-scrollbar max-h-[600px]">
            <table class="w-full text-left border-collapse text-xs">
                <thead class="bg-slate-800 text-white sticky top-0 z-20 uppercase tracking-wider text-[11px]">
                    @if ($showAll)
                        <tr>
                            <th class="p-2.5 border-r border-slate-700">#</th>
                            <th class="p-2.5 border-r border-slate-700">A: Waktu Pesanan</th>
                            <th class="p-2.5 border-r border-slate-700">B: Toko</th>
                            <th class="p-2.5 border-r border-slate-700 min-w-[200px]">C: Nama Produk</th>
                            <th class="p-2.5 border-r border-slate-700">D: SKU</th>
                            <th class="p-2.5 border-r border-slate-700">E: Variasi</th>
                            <th class="p-2.5 border-r border-slate-700 text-right">F: Harga</th>
                            <th class="p-2.5 border-r border-slate-700 text-center">G: Jml</th>
                            <th class="p-2.5 border-r border-slate-700 text-right">H: Subtotal</th>
                            <th class="p-2.5 border-r border-slate-700 text-right">I: By.Kelola</th>
                            <th class="p-2.5 border-r border-slate-700 text-right">J: By.Trx</th>
                            <th class="p-2.5 border-r border-slate-700 text-right">K: Vch.Toko</th>
                            <th class="p-2.5 border-r border-slate-700 text-right">L: Voucher</th>
                            <th class="p-2.5 border-r border-slate-700">M: Pembayaran</th>
                            <th class="p-2.5 border-r border-slate-700">N: Nomor Pesanan</th>
                            <th class="p-2.5 border-r border-slate-700">O: No. Resi</th>
                            <th class="p-2.5 border-r border-slate-700">P: Waktu Dikirim</th>
                            <th class="p-2.5 border-r border-slate-700">Q: Status</th>
                            <th class="p-2.5 border-r border-slate-700 bg-indigo-950">R: model1</th>
                            <th class="p-2.5 border-r border-slate-700 bg-indigo-950">S: model2</th>
                            <th class="p-2.5 border-r border-slate-700 bg-indigo-900">T: fix model</th>
                            <th class="p-2.5 border-r border-slate-700 bg-indigo-900">U: size</th>
                            <th class="p-2.5 border-r border-slate-700 bg-indigo-950">V: warna</th>
                            <th class="p-2.5 border-r border-slate-700 bg-indigo-950 text-center">W: isi</th>
                            <th class="p-2.5 border-r border-slate-700 bg-indigo-950 text-right">X: dana kotor</th>
                            <th class="p-2.5 border-r border-slate-700 bg-indigo-950 text-right">Y: admin</th>
                            <th class="p-2.5 border-r border-slate-700 bg-sky-900 text-right">Z: pelepasan</th>
                            <th class="p-2.5 border-r border-slate-700 bg-amber-900 text-right">AA: HPP</th>
                            <th class="p-2.5 bg-emerald-900 text-right">AB: omset</th>
                        </tr>
                    @else
                        <tr>
                            <th class="p-2.5 border-r border-slate-700">#</th>
                            <th class="p-2.5 border-r border-slate-700">N: Nomor Pesanan</th>
                            <th class="p-2.5 border-r border-slate-700">B: Toko</th>
                            <th class="p-2.5 border-r border-slate-700 min-w-[220px]">C · D · E: Produk / SKU / Variasi</th>
                            <th class="p-2.5 border-r border-slate-700">Q: Status</th>
                            <th class="p-2.5 border-r border-slate-700 bg-indigo-900">T: Fix Model</th>
                            <th class="p-2.5 border-r border-slate-700 bg-indigo-900">U: Size</th>
                            <th class="p-2.5 border-r border-slate-700 bg-indigo-950">V: Warna</th>
                            <th class="p-2.5 border-r border-slate-700 bg-indigo-950 text-center">W: Isi</th>
                            <th class="p-2.5 border-r border-slate-700 bg-indigo-950 text-right">X: Dana Kotor</th>
                            <th class="p-2.5 border-r border-slate-700 bg-indigo-950 text-right">Y: Admin</th>
                            <th class="p-2.5 border-r border-slate-700 bg-sky-900 text-right">Z: Pelepasan</th>
                            <th class="p-2.5 border-r border-slate-700 bg-amber-900 text-right">AA: HPP</th>
                            <th class="p-2.5 bg-emerald-900 text-right">AB: Omset</th>
                        </tr>
                    @endif
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse ($orders as $row)
                        @php
                            $rowClass = $row->is_cancelled ? 'bg-rose-50/50 text-slate-400 line-through' : ($row->missing_hpp ? 'bg-amber-50/70 hover:bg-amber-100/60' : 'hover:bg-slate-50');
                            $countBadge = $row->order_count > 1 ? '<span class="ml-1 px-1.5 py-0.5 rounded bg-indigo-100 text-indigo-700 font-bold text-[10px]">'.$row->order_count.'x</span>' : '';
                            $statusBadge = $row->is_cancelled
                                ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700">'.(strtoupper(trim((string) $row->status_marketplace)) === 'UNPAID' ? 'Unpaid' : 'Cancellation').'</span>'
                                : '<span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-100 text-emerald-700">'.e($row->status_marketplace ?: 'Active').'</span>';
                            $hppDisplay = ($row->is_cancelled || ! $row->dana_kotor)
                                ? '-'
                                : ($row->missing_hpp ? '<span class="text-amber-700 font-bold text-[11px]"><i class="fa-solid fa-triangle-exclamation mr-1"></i>Pilih Model/Size</span>' : Format::rupiah($row->hpp));
                            $omsetDisplay = ($row->is_cancelled || $row->missing_hpp || ! $row->dana_kotor) ? '-' : '<span class="font-bold '.($row->omset >= 0 ? 'text-emerald-700' : 'text-rose-600').'">'.Format::rupiah($row->omset).'</span>';
                        @endphp
                        <tr class="{{ $rowClass }}">
                            <td class="p-2.5 border-r border-slate-100 font-mono text-slate-400">{{ $row->id }}</td>

                            @if ($showAll)
                                <td class="p-2.5 border-r border-slate-100 whitespace-nowrap">{{ $row->waktu_pesanan }}</td>
                                <td class="p-2.5 border-r border-slate-100 font-medium">{{ $row->nama_toko }}</td>
                                <td class="p-2.5 border-r border-slate-100">{{ $row->nama_produk }}</td>
                                <td class="p-2.5 border-r border-slate-100 font-mono text-[11px]">{{ $row->sku }}</td>
                                <td class="p-2.5 border-r border-slate-100">{{ $row->nama_variasi }}</td>
                                <td class="p-2.5 border-r border-slate-100 text-right">{{ Format::rupiah($row->harga_satuan) }}</td>
                                <td class="p-2.5 border-r border-slate-100 text-center">{{ Format::number($row->jumlah) }}</td>
                                <td class="p-2.5 border-r border-slate-100 text-right">{{ Format::rupiah($row->subtotal_produk) }}</td>
                                <td class="p-2.5 border-r border-slate-100 text-right">{{ Format::rupiah($row->biaya_pengelolaan) }}</td>
                                <td class="p-2.5 border-r border-slate-100 text-right">{{ Format::rupiah($row->biaya_transaksi) }}</td>
                                <td class="p-2.5 border-r border-slate-100 text-right">{{ Format::rupiah($row->voucher_toko) }}</td>
                                <td class="p-2.5 border-r border-slate-100 text-right">{{ Format::rupiah($row->voucher) }}</td>
                                <td class="p-2.5 border-r border-slate-100">{{ $row->metode_pembayaran }}</td>
                                <td class="p-2.5 border-r border-slate-100 font-mono whitespace-nowrap">{!! e($row->nomor_pesanan).$countBadge !!}</td>
                                <td class="p-2.5 border-r border-slate-100 font-mono">{{ $row->nomor_resi }}</td>
                                <td class="p-2.5 border-r border-slate-100 whitespace-nowrap">{{ $row->waktu_dikirim }}</td>
                                <td class="p-2.5 border-r border-slate-100">{!! $statusBadge !!}</td>
                                <td class="p-2.5 border-r border-slate-100">{{ $row->model1 }}</td>
                                <td class="p-2.5 border-r border-slate-100">{{ $row->model2 }}</td>
                            @else
                                <td class="p-2.5 border-r border-slate-100 font-mono whitespace-nowrap">
                                    <div class="font-semibold text-slate-800">{!! e($row->nomor_pesanan).$countBadge !!}</div>
                                    <div class="text-[10px] text-slate-400">{{ $row->waktu_pesanan }}</div>
                                </td>
                                <td class="p-2.5 border-r border-slate-100 font-medium text-slate-700">{{ $row->nama_toko }}</td>
                                <td class="p-2.5 border-r border-slate-100">
                                    <div class="font-medium text-slate-800 line-clamp-1">{{ $row->nama_produk }}</div>
                                    <div class="text-[11px] font-mono text-brand-600">SKU: {{ $row->sku ?: '-' }}</div>
                                    <div class="text-[11px] text-slate-500 mt-0.5">{{ $row->nama_variasi }}</div>
                                </td>
                                <td class="p-2.5 border-r border-slate-100">{!! $statusBadge !!}</td>
                            @endif

                            <td class="p-2.5 border-r border-slate-100">
                                @if ($row->is_cancelled)
                                    -
                                @else
                                    <select onchange="updateOverride({{ $row->id }}, 'model', this.value)" class="px-2 py-1 rounded border {{ $row->fix_model ? 'border-slate-200 bg-white text-slate-800' : 'border-amber-400 bg-amber-100 text-amber-900 font-bold' }} text-xs">
                                        <option value="">-- Pilih --</option>
                                        @foreach ($models as $model)
                                            <option value="{{ $model }}" @selected($row->fix_model === $model)>{{ $model }}</option>
                                        @endforeach
                                    </select>
                                @endif
                            </td>
                            <td class="p-2.5 border-r border-slate-100">
                                @if ($row->is_cancelled)
                                    -
                                @else
                                    <select onchange="updateOverride({{ $row->id }}, 'size', this.value)" class="px-2 py-1 rounded border {{ $row->size ? 'border-slate-200 bg-white text-slate-800' : 'border-amber-400 bg-amber-100 text-amber-900 font-bold' }} text-xs">
                                        <option value="">-- Size --</option>
                                        @foreach ($sizes as $size)
                                            <option value="{{ $size }}" @selected($row->size === $size)>{{ $size }}</option>
                                        @endforeach
                                    </select>
                                @endif
                            </td>
                            <td class="p-2.5 border-r border-slate-100 capitalize">{{ $row->warna }}</td>
                            <td class="p-2.5 border-r border-slate-100 text-center font-bold">{{ $row->is_cancelled ? '-' : Format::number($row->isi) }}</td>
                            <td class="p-2.5 border-r border-slate-100 text-right">{{ $row->is_cancelled ? '-' : Format::rupiah($row->dana_kotor) }}</td>
                            <td class="p-2.5 border-r border-slate-100 text-right text-rose-600">{{ $row->is_cancelled ? '-' : Format::rupiah($row->admin) }}</td>
                            <td class="p-2.5 border-r border-slate-100 text-right font-semibold text-sky-700">{{ $row->is_cancelled ? '-' : Format::rupiah($row->pelepasan_dana) }}</td>
                            <td class="p-2.5 border-r border-slate-100 text-right">{!! $hppDisplay !!}</td>
                            <td class="p-2.5 text-right">{!! $omsetDisplay !!}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $showAll ? 29 : 14 }}" class="p-8 text-center text-slate-400">
                                Tidak ada baris pesanan yang cocok dengan filter pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot class="bg-slate-100 font-bold text-slate-900 sticky bottom-0 z-10 border-t-2 border-slate-300 text-xs">
                    <tr>
                        <td colspan="{{ $showAll ? 23 : 8 }}" class="p-3 text-right uppercase tracking-wider text-[11px] text-slate-600">Total (Sesuai Filter Aktif):</td>
                        <td class="p-3 text-center font-extrabold">{{ Format::number($aggregate->total_isi ?? 0) }}</td>
                        <td class="p-3 text-right font-extrabold">{{ Format::rupiah($aggregate->total_kotor ?? 0) }}</td>
                        <td class="p-3 text-right font-extrabold text-rose-600">{{ Format::rupiah($aggregate->total_admin ?? 0) }}</td>
                        <td class="p-3 text-right font-extrabold text-sky-700">{{ Format::rupiah($aggregate->total_release ?? 0) }}</td>
                        <td class="p-3 text-right font-extrabold text-amber-800">{{ Format::rupiah($aggregate->total_hpp ?? 0) }}</td>
                        <td class="p-3 text-right font-extrabold text-emerald-700">{{ Format::rupiah($aggregate->total_omset ?? 0) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="px-4 py-3 bg-slate-50 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3 text-xs text-slate-600">
            <div class="flex items-center gap-2">
                <span>Tampilkan:</span>
                @php($pageSizeUrl = route('dashboard', request()->except(['page', 'page_size'])))
                <select onchange="window.location.href = {{ Illuminate\Support\Js::from($pageSizeUrl) }} + ({{ Illuminate\Support\Js::from($pageSizeUrl) }}.includes('?') ? '&' : '?') + 'page_size=' + this.value" class="px-2 py-1 rounded-lg border border-slate-300 bg-white font-semibold">
                    @foreach ([25, 50, 100, 500] as $sizeOption)
                        <option value="{{ $sizeOption }}" @selected($filters['page_size'] === $sizeOption)>{{ $sizeOption }} baris</option>
                    @endforeach
                </select>
                <span>Menampilkan {{ $orders->firstItem() ?? 0 }} - {{ $orders->lastItem() ?? 0 }} dari {{ Format::number($orders->total()) }} baris</span>
            </div>
            <div class="flex items-center gap-1.5">
                @if ($orders->onFirstPage())
                    <span class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white opacity-40 font-semibold"><i class="fa-solid fa-chevron-left mr-1"></i> Sebelumnya</span>
                @else
                    <a href="{{ $orders->previousPageUrl() }}" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 font-semibold"><i class="fa-solid fa-chevron-left mr-1"></i> Sebelumnya</a>
                @endif
                <span class="px-3 py-1.5 font-bold text-slate-800">Hal {{ $orders->currentPage() }} / {{ $orders->lastPage() }}</span>
                @if ($orders->hasMorePages())
                    <a href="{{ $orders->nextPageUrl() }}" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 font-semibold">Berikutnya <i class="fa-solid fa-chevron-right ml-1"></i></a>
                @else
                    <span class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white opacity-40 font-semibold">Berikutnya <i class="fa-solid fa-chevron-right ml-1"></i></span>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    async function updateOverride(id, field, value) {
        try {
            await sendJson(`{{ url('/orders') }}/${id}/override`, 'PATCH', { field, value });
            showToast('Perubahan disimpan. Menghitung ulang...', 'info');
            setTimeout(() => location.reload(), 350);
        } catch (e) {
            showToast('Gagal menyimpan perubahan: ' + e.message, 'error');
        }
    }

    const modelData = @json($byModel);
    const sizeData = @json($bySize);
    const storeData = @json($storeStats);
    const storeKeys = Object.keys(storeData);

    const rupiahTick = (val) => 'Rp ' + Math.round(val / 1000).toLocaleString('id-ID') + 'k';

    new Chart(document.getElementById('chartByModel'), {
        type: 'bar',
        data: {
            labels: Object.keys(modelData),
            datasets: [
                { label: 'Pelepasan Dana', data: Object.values(modelData).map(v => Math.round(v.release)), backgroundColor: '#0284c7', borderRadius: 6 },
                { label: 'Modal HPP', data: Object.values(modelData).map(v => Math.round(v.hpp)), backgroundColor: '#d97706', borderRadius: 6 },
                { label: 'Omset Bersih', data: Object.values(modelData).map(v => Math.round(v.profit)), backgroundColor: '#059669', borderRadius: 6 },
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } },
            scales: { y: { ticks: { font: { size: 10 }, callback: rupiahTick } } }
        }
    });

    const orderedSizes = ['S', 'M', 'L', 'XL', '2XL', '3XL', '4XL', '5XL', '6XL'].filter(s => sizeData[s] !== undefined);
    Object.keys(sizeData).forEach(s => { if (!orderedSizes.includes(s)) orderedSizes.push(s); });

    new Chart(document.getElementById('chartBySize'), {
        type: 'bar',
        data: {
            labels: orderedSizes,
            datasets: [{ label: 'Qty Terjual (Pcs)', data: orderedSizes.map(s => sizeData[s] || 0), backgroundColor: '#7c3aed', borderRadius: 6 }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { precision: 0, font: { size: 10 } } } }
        }
    });

    new Chart(document.getElementById('chartByStore'), {
        type: 'bar',
        data: {
            labels: storeKeys,
            datasets: [
                { label: 'Omset (Sblm Iklan)', data: storeKeys.map(k => Math.round(storeData[k].omset)), backgroundColor: '#6366f1', borderRadius: 6 },
                { label: 'Biaya Iklan', data: storeKeys.map(k => Math.round(storeData[k].ads)), backgroundColor: '#d946ef', borderRadius: 6 },
                { label: 'Net Profit (Final)', data: storeKeys.map(k => Math.round(storeData[k].netAfterAds)), backgroundColor: '#10b981', borderRadius: 6 },
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } },
            scales: { y: { ticks: { font: { size: 10 }, callback: rupiahTick } } }
        }
    });
</script>
@endpush
