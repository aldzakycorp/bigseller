@extends('layouts.app')

@section('title', $store.' — BigSeller Processor')

@php
    use App\Support\Format;
    use App\Support\Tanggal;

    $isQuick      = $store === 'Pesanan Kilat';
    $showAds      = ! $isQuick;
    $isCollection = ! $isQuick && $store === 'Collection';
    $storeRoute   = $storeRoutes['order'];
    $storeRouteParams = $storeRoutes['params'];
    $orderRouteParams = $storeRoutes['params'];
    $orderUrl = route($storeRoutes['order'], $storeRoutes['params']);
    $iklanUrl = route($storeRoutes['iklan'], $storeRoutes['params']);
    $keuanganUrl = route($storeRoutes['keuangan'], $storeRoutes['params']);
    $saldoUrl = route($storeRoutes['saldo'], $storeRoutes['params']);
    $saldoCairUrl = route($storeRoutes['saldo_cair'], $storeRoutes['params']);
    $storeLabel = $store === 'Semua Toko' ? 'Semua Toko' : 'Toko '.$store;
@endphp

@section('content')
<div class="space-y-5">

    @unless ($isQuick)
        {{-- Tab navigasi --}}
        <div class="flex items-center gap-1 bg-white border border-slate-200 rounded-2xl p-1.5 shadow-sm w-fit">
            <a href="{{ $orderUrl }}"
               class="px-4 py-2 rounded-xl text-xs font-semibold transition bg-brand-600 text-white shadow-sm">
                <i class="fa-solid fa-box mr-1.5"></i>Order
            </a>
            <a href="{{ $iklanUrl }}"
               class="px-4 py-2 rounded-xl text-xs font-semibold transition text-slate-600 hover:bg-slate-100">
                <i class="fa-solid fa-bullhorn mr-1.5"></i>Iklan
            </a>
            <a href="{{ $keuanganUrl }}"
               class="px-4 py-2 rounded-xl text-xs font-semibold transition text-slate-600 hover:bg-slate-100">
                <i class="fa-solid fa-wallet mr-1.5"></i>Keuangan
            </a>
            <a href="{{ $saldoUrl }}"
               class="px-4 py-2 rounded-xl text-xs font-semibold transition text-slate-600 hover:bg-slate-100">
                <i class="fa-solid fa-scale-balanced mr-1.5"></i>Saldo
            </a>
            <a href="{{ $saldoCairUrl }}"
               class="px-4 py-2 rounded-xl text-xs font-semibold transition text-slate-600 hover:bg-slate-100">
                <i class="fa-solid fa-money-bill-wave mr-1.5"></i>Saldo Cair
            </a>
        </div>
    @endunless

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 {{ $showAds ? 'xl:grid-cols-6' : 'xl:grid-cols-4' }} gap-3.5">
        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between text-slate-400 mb-1.5">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Omset (Sblm Iklan)</span>
                <i class="fa-solid fa-chart-line text-emerald-600 bg-emerald-50 p-2 rounded-lg text-xs"></i>
            </div>
            <div class="text-base font-extrabold text-emerald-700">{{ Format::rupiah($totals['omset']) }}</div>
            <div class="text-[11px] text-slate-500 mt-1">{{ Format::number($totals['pcs']) }} pcs &middot; {{ Format::number($totals['orderCount']) }} pesanan</div>
        </div>

        @if ($showAds)
            <div class="bg-white rounded-2xl p-4 border border-fuchsia-200 shadow-sm">
                <div class="flex items-center justify-between mb-1.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-fuchsia-700">Total Biaya Iklan</span>
                    <i class="fa-solid fa-bullhorn text-fuchsia-600 bg-fuchsia-50 p-2 rounded-lg text-xs"></i>
                </div>
                <div class="text-base font-extrabold text-fuchsia-700">{{ Format::rupiah($totals['ads']) }}</div>
                <div class="text-[11px] text-slate-500 mt-1">{{ Format::number($totals['adRows']) }} baris iklan</div>
            </div>

            <div class="bg-gradient-to-br from-slate-900 to-slate-700 rounded-2xl p-4 text-white shadow-sm">
                <div class="flex items-center justify-between mb-1.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-300">Net Profit Toko</span>
                    <i class="fa-solid fa-sack-dollar text-emerald-300 bg-white/10 p-2 rounded-lg text-xs"></i>
                </div>
                <div class="text-base font-extrabold {{ $totals['net'] >= 0 ? 'text-emerald-300' : 'text-rose-300' }}">{{ Format::rupiah($totals['net']) }}</div>
                <div class="text-[11px] text-slate-300 mt-1">Omset - Iklan</div>
            </div>
        @endif

        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between text-slate-400 mb-1.5">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Dana Kotor</span>
                <i class="fa-solid fa-coins text-indigo-600 bg-indigo-50 p-2 rounded-lg text-xs"></i>
            </div>
            <div class="text-base font-extrabold text-slate-900">{{ Format::rupiah($totals['gross']) }}</div>
            <div class="text-[11px] text-slate-500 mt-1">Admin {{ Format::rupiah($totals['admin']) }}</div>
        </div>

        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between text-slate-400 mb-1.5">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Pelepasan Dana</span>
                <i class="fa-solid fa-wallet text-sky-600 bg-sky-50 p-2 rounded-lg text-xs"></i>
            </div>
            <div class="text-base font-extrabold text-sky-700">{{ Format::rupiah($totals['release']) }}</div>
            <div class="text-[11px] text-slate-500 mt-1">Total HPP {{ Format::rupiah($totals['hpp']) }}</div>
        </div>

        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between text-slate-400 mb-1.5">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Status Baris</span>
                <i class="fa-solid fa-list-check text-brand-600 bg-brand-50 p-2 rounded-lg text-xs"></i>
            </div>
            <div class="text-base font-extrabold text-slate-900">{{ Format::number($totals['activeRows']) }} aktif</div>
            <div class="text-[11px] text-slate-500 mt-1">
                {{ Format::number($totals['cancelled']) }} batal
                @if ($totals['missing'] > 0)
                    &middot; <span class="text-amber-600 font-semibold">{{ Format::number($totals['missing']) }} HPP kosong</span>
                @endif
            </div>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm space-y-3">
        <div class="flex flex-wrap items-center gap-2">
            <span class="text-xs font-semibold text-slate-600 mr-1 flex items-center gap-2">
                <i class="fa-solid fa-calendar-days text-slate-400"></i> Bulan
            </span>
            @forelse ($availableMonths as $monthOption)
                @php $isActiveMonth = $monthOption === $activeMonthKey; @endphp
                <a href="{{ route($storeRoute, array_merge($storeRouteParams, array_filter(['month' => $monthOption, 'q' => $search !== '' ? $search : null, 'date_from' => ($dateFrom ?? '') !== '' ? $dateFrom : null, 'date_to' => ($dateTo ?? '') !== '' ? $dateTo : null]))) }}"
                   class="px-3.5 py-2 rounded-xl text-xs font-bold transition {{ $isActiveMonth ? 'bg-slate-900 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                    {{ Tanggal::monthLabel($monthOption) }}
                    <span class="ml-1 text-[10px] {{ $isActiveMonth ? 'text-white/60' : 'text-slate-400' }}">{{ $months[$monthOption]['days'] }} hari</span>
                </a>
            @empty
                <span class="text-xs text-slate-400">Belum ada bulan</span>
            @endforelse
        </div>

        <form action="{{ $orderUrl }}" method="GET" class="flex flex-wrap items-center gap-2.5">
            <input type="hidden" name="month" value="{{ $activeMonthKey }}">
            <input type="hidden" name="date_from" value="{{ $dateFrom ?? '' }}">
            <input type="hidden" name="date_to" value="{{ $dateTo ?? '' }}">
            <div class="relative flex-1 min-w-[220px]">
                <i class="fa-solid fa-magnifying-glass text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 text-xs"></i>
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari No. Pesanan, SKU, Produk, Warna..." class="w-full pl-8 pr-3 py-2 rounded-xl border border-slate-200 text-xs focus:outline-none focus:border-brand-500">
            </div>
            <button type="submit" class="px-3 py-2 rounded-xl bg-slate-800 text-white text-xs font-semibold hover:bg-slate-700">
                <i class="fa-solid fa-magnifying-glass mr-1"></i> Cari
            </button>
            @if ($search !== '')
                <a href="{{ route($storeRoute, array_merge($storeRouteParams, array_filter(['month' => $activeMonthKey, 'date_from' => ($dateFrom ?? '') !== '' ? $dateFrom : null, 'date_to' => ($dateTo ?? '') !== '' ? $dateTo : null]))) }}" class="px-3 py-2 rounded-xl bg-slate-100 text-slate-600 text-xs font-semibold hover:bg-slate-200">
                    Reset Pencarian
                </a>
            @endif
        </form>

        <form action="{{ $orderUrl }}" method="GET" class="flex flex-wrap items-center gap-2.5">
            <input type="hidden" name="month" value="{{ $activeMonthKey }}">
            <input type="hidden" name="q" value="{{ $search }}">
            <span class="text-xs font-semibold text-slate-600 flex items-center gap-2">
                <i class="fa-solid fa-calendar text-slate-400"></i> Tanggal
            </span>
            <input type="date" name="date_from" value="{{ $dateFrom ?? '' }}" class="px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white focus:outline-none focus:border-brand-500">
            <span class="text-xs text-slate-400">s/d</span>
            <input type="date" name="date_to" value="{{ $dateTo ?? '' }}" class="px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white focus:outline-none focus:border-brand-500">
            <button type="submit" class="px-3 py-2 rounded-xl bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700">
                <i class="fa-solid fa-filter mr-1"></i> Terapkan
            </button>
            @if (($dateFrom ?? '') !== '' || ($dateTo ?? '') !== '')
                <a href="{{ route($storeRoute, array_merge($storeRouteParams, array_filter(['month' => $activeMonthKey, 'q' => $search !== '' ? $search : null]))) }}" class="px-3 py-2 rounded-xl bg-slate-100 text-slate-600 text-xs font-semibold hover:bg-slate-200">
                    Reset Tanggal
                </a>
            @endif
        </form>
    </div>

    @if ($activeMonth)
        <div class="bg-white rounded-2xl border border-slate-200 px-4 py-3 shadow-sm flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <i class="fa-regular fa-calendar-days {{ $isQuick ? 'text-amber-600' : ($isCollection ? 'text-indigo-600' : 'text-emerald-600') }}"></i>
                <h2 class="text-sm font-bold text-slate-900">Rekap Harian — {{ Tanggal::monthLabel($activeMonthKey) }}</h2>
            </div>
            <span class="text-[11px] text-slate-500">
                {{ count($days) }} tanggal &middot; {{ Format::number($activeMonth['metrics']['rows']) }} baris pesanan
                @if ($showAds)
                    &middot; {{ Format::number($activeMonth['metrics']['adRows']) }} baris iklan
                @endif
            </span>
        </div>
    @endif

    @forelse ($days as $dateKey => $group)
        @php
            $metrics = $group['metrics'];
            $dateOrders = $group['orders'];
            $dateAds = $group['ads'];
        @endphp
        <details class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden" @if ($loop->first) open @endif>
            <summary class="p-4 cursor-pointer hover:bg-slate-50 transition-colors flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-xl {{ $isQuick ? 'bg-amber-50 text-amber-600' : ($isCollection ? 'bg-indigo-50 text-indigo-600' : 'bg-emerald-50 text-emerald-600') }} flex items-center justify-center shrink-0">
                        <i class="fa-regular fa-calendar"></i>
                    </div>
                    <div>
                        <div class="text-sm font-bold text-slate-900">{{ Tanggal::label($dateKey) }}</div>
                        <div class="text-[11px] text-slate-500">
                            {{ Format::number($metrics['rows']) }} baris pesanan
                            @if ($showAds)
                                &middot; {{ Format::number($metrics['adRows']) }} baris iklan
                            @endif
                            &middot; {{ Format::number($metrics['pcs']) }} pcs
                        </div>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2 text-[11px]">
                    <span class="px-2 py-0.5 rounded-lg bg-emerald-50 text-emerald-700 font-semibold">Omset {{ Format::rupiah($metrics['omset']) }}</span>
                    @if ($showAds)
                        <span class="px-2 py-0.5 rounded-lg bg-fuchsia-50 text-fuchsia-700 font-semibold">Iklan {{ Format::rupiah($metrics['ads']) }}</span>
                        <span class="px-2 py-0.5 rounded-lg {{ $metrics['net'] >= 0 ? 'bg-slate-900 text-emerald-300' : 'bg-rose-100 text-rose-700' }} font-bold">Net {{ Format::rupiah($metrics['net']) }}</span>
                    @endif
                    <i class="fa-solid fa-chevron-down chevron text-slate-400 ml-1"></i>
                </div>
            </summary>

            <div class="border-t border-slate-100 p-4 space-y-5">
                <div>
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 flex items-center gap-2">
                            <i class="fa-solid fa-file-excel text-brand-600"></i> Pesanan BigSeller
                            <span class="px-2 py-0.5 rounded-full bg-brand-50 text-brand-700 text-[10px]">{{ Format::number(count($dateOrders)) }} baris</span>
                        </h3>
                        <span class="text-[11px] text-slate-500">{{ Format::number($metrics['orderCount']) }} pesanan unik</span>
                    </div>

                    @if (count($dateOrders) > 0)
                        <div class="overflow-x-auto custom-scrollbar max-h-96 border border-slate-200 rounded-xl">
                            <table class="w-full min-w-[1050px] text-left text-xs">
                                <thead class="bg-slate-800 text-white sticky top-0 z-10 uppercase tracking-wider text-[10px]">
                                    <tr>
                                        <th class="p-2.5">Waktu</th>
                                        <th class="p-2.5">No. Pesanan</th>
                                        <th class="p-2.5">SKU</th>
                                        <th class="p-2.5">Variasi</th>
                                        <th class="p-2.5">Model</th>
                                        <th class="p-2.5">Size</th>
                                        <th class="p-2.5 text-right">Qty</th>
                                        <th class="p-2.5 text-right">Dana Kotor</th>
                                        <th class="p-2.5 text-right">Admin</th>
                                        <th class="p-2.5 text-right">HPP</th>
                                        <th class="p-2.5 text-right">Omset</th>
                                        <th class="p-2.5 text-right">Iklan</th>
                                        <th class="p-2.5 text-right">Profit</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($dateOrders as $order)
                                        <tr class="border-b border-slate-100 last:border-0 {{ $order->is_cancelled ? 'bg-rose-50/40 text-slate-400' : 'hover:bg-slate-50' }}">
                                            <td class="p-2.5 whitespace-nowrap text-slate-500">{{ Tanggal::timeLabel($order->waktu_pesanan) }}</td>
                                            <td class="p-2.5">
                                                <div class="font-mono text-[11px] text-slate-700">{{ $order->nomor_pesanan ?: '-' }}</div>
                                                <div class="mt-1">
                                                    @if ($order->is_cancelled)
                                                        <span class="px-2 py-0.5 rounded bg-rose-100 text-rose-700 font-semibold">{{ strtoupper(trim((string) $order->status_marketplace)) === 'UNPAID' ? 'Unpaid' : 'Batal' }}</span>
                                                    @else
                                                        <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-700 font-semibold">{{ $order->status_marketplace ?: 'Aktif' }}</span>
                                                    @endif
                                                </div>
                                            </td>
                                            <td class="p-2.5 font-mono text-[11px] text-slate-600">{{ $order->sku ?: '-' }}</td>
                                            <td class="p-2.5 text-[11px] text-slate-600">{{ $order->nama_variasi ?: '-' }}</td>
                                            <td class="p-2.5">
                                                @if ($order->fix_model)
                                                    <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 font-semibold">{{ $order->fix_model }}</span>
                                                @else
                                                    <span class="text-slate-400">-</span>
                                                @endif
                                            </td>
                                            <td class="p-2.5 font-semibold text-slate-700">{{ $order->size ?: '-' }}</td>
                                            <td class="p-2.5 text-right font-bold text-slate-800">{{ Format::number($order->isi) }}</td>
                                            <td class="p-2.5 text-right text-slate-700">{{ Format::rupiah($order->dana_kotor) }}</td>
                                            <td class="p-2.5 text-right text-rose-600">{{ Format::rupiah($order->admin) }}</td>
                                            <td class="p-2.5 text-right text-amber-700 font-semibold">{{ $order->missing_hpp || ! $order->dana_kotor || $order->is_cancelled ? '-' : Format::rupiah($order->hpp) }}</td>
                                            <td class="p-2.5 text-right font-bold {{ (!$order->is_cancelled && $order->dana_kotor && !$order->missing_hpp && $order->omset < 0) ? 'text-rose-600' : 'text-emerald-700' }}">{{ $order->is_cancelled || ! $order->dana_kotor ? '-' : ($order->missing_hpp ? '-' : Format::rupiah($order->omset)) }}</td>
                                            <td class="p-2.5 text-right text-fuchsia-700 font-semibold">{{ $order->allocated_ad > 0 ? Format::rupiah($order->allocated_ad) : '-' }}</td>
                                            @php
                                                $profit = (! $order->is_cancelled && $order->dana_kotor && ! $order->missing_hpp)
                                                    ? ($order->omset - ($order->allocated_ad ?? 0))
                                                    : null;
                                            @endphp
                                            <td class="p-2.5 text-right font-bold {{ $profit === null ? '' : ($profit >= 0 ? 'text-emerald-700' : 'text-rose-600') }}">
                                                {{ $profit === null ? '-' : Format::rupiah($profit) }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-xs text-slate-500 bg-slate-50 border border-slate-200 rounded-xl px-3 py-3">
                            Tidak ada pesanan BigSeller pada tanggal ini.
                        </div>
                    @endif
                </div>

                @if ($showAds)
                    <div class="rounded-xl border border-fuchsia-200 bg-fuchsia-50/40 px-4 py-3 flex flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <i class="fa-solid fa-bullhorn text-fuchsia-600"></i>
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700">Total Iklan {{ $storeLabel }}</h3>
                            <span class="px-2 py-0.5 rounded-full bg-fuchsia-100 text-fuchsia-700 text-[10px] font-semibold">{{ Format::number(count($dateAds)) }} baris</span>
                        </div>
                        @if (count($dateAds) > 0)
                            <div class="flex flex-wrap items-center gap-2 text-[11px]">
                                <span class="px-2 py-0.5 rounded-lg bg-white text-slate-700 font-semibold border border-fuchsia-100">Terjual {{ Format::number($metrics['pcs']) }} pcs</span>
                                <span class="px-2 py-0.5 rounded-lg bg-fuchsia-700 text-white font-bold">Biaya {{ Format::rupiah($metrics['ads']) }}</span>
                            </div>
                        @else
                            <div class="flex flex-wrap items-center gap-2 text-[11px] text-slate-500">
                                <span>Tidak ada data iklan pada tanggal ini.</span>
                                <a href="{{ route('ads.index', $storeRoutes['params']) }}" class="font-semibold text-fuchsia-700 hover:underline">Upload iklan {{ $sourceFile }}</a>
                            </div>
                        @endif
                    </div>
                @endif

                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-7 gap-2 text-xs">
                    <div class="bg-slate-50 border border-slate-200 rounded-lg p-2.5">
                        <span class="text-[10px] text-slate-500 block">Dana Kotor</span>
                        <span class="font-bold text-slate-800">{{ Format::rupiah($metrics['gross']) }}</span>
                    </div>
                    <div class="bg-slate-50 border border-slate-200 rounded-lg p-2.5">
                        <span class="text-[10px] text-slate-500 block">Admin</span>
                        <span class="font-bold text-rose-600">{{ Format::rupiah($metrics['admin']) }}</span>
                    </div>
                    <div class="bg-slate-50 border border-slate-200 rounded-lg p-2.5">
                        <span class="text-[10px] text-slate-500 block">Pelepasan Dana</span>
                        <span class="font-bold text-sky-700">{{ Format::rupiah($metrics['release']) }}</span>
                    </div>
                    <div class="bg-slate-50 border border-slate-200 rounded-lg p-2.5">
                        <span class="text-[10px] text-slate-500 block">HPP</span>
                        <span class="font-bold text-amber-700">{{ Format::rupiah($metrics['hpp']) }}</span>
                    </div>
                    <div class="bg-slate-50 border border-slate-200 rounded-lg p-2.5">
                        <span class="text-[10px] text-slate-500 block">Iklan</span>
                        <span class="font-bold text-fuchsia-700">{{ Format::rupiah($metrics['ads']) }}</span>
                    </div>
                    <div class="bg-slate-50 border border-slate-200 rounded-lg p-2.5">
                        <span class="text-[10px] text-slate-500 block">Omset</span>
                        <span class="font-bold text-emerald-700">{{ Format::rupiah($metrics['omset']) }}</span>
                    </div>
                    <div class="bg-slate-50 border border-slate-200 rounded-lg p-2.5">
                        <span class="text-[10px] text-slate-500 block">Net Setelah Iklan</span>
                        <span class="font-bold {{ $metrics['net'] >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">{{ Format::rupiah($metrics['net']) }}</span>
                    </div>
                </div>
            </div>
        </details>
    @empty
        <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center shadow-sm">
            <div class="w-16 h-16 rounded-2xl {{ $isQuick ? 'bg-amber-50 text-amber-500' : ($isCollection ? 'bg-indigo-50 text-indigo-500' : 'bg-emerald-50 text-emerald-500') }} flex items-center justify-center mx-auto mb-3">
                <i class="fa-solid fa-inbox text-2xl"></i>
            </div>
            <h3 class="text-sm font-bold text-slate-800">Belum ada data {{ $storeLabel }}</h3>
            <p class="text-xs text-slate-500 mt-1">
                @if ($isQuick)
                    Belum ada pesanan BigSeller dengan status MATCHED.
                @else
                    Upload file BigSeller dan iklan {{ $sourceFile }} untuk mulai melihat rekap harian per bulan.
                @endif
            </p>
            <div class="flex flex-wrap items-center justify-center gap-2 mt-4">
                <a href="{{ route('bigseller.index') }}" class="px-4 py-2 rounded-xl bg-brand-600 text-white text-xs font-semibold hover:bg-brand-700">Upload BigSeller</a>
                @if ($showAds)
                    <a href="{{ route('ads.index', $storeRoutes['params']) }}" class="px-4 py-2 rounded-xl bg-fuchsia-50 text-fuchsia-700 text-xs font-semibold hover:bg-fuchsia-100">Upload Iklan</a>
                @endif
            </div>
        </div>
    @endforelse
</div>
@endsection
