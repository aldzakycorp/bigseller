@extends('layouts.app')

@section('title', 'Saldo Cair '.$store.' — BigSeller Processor')

@php
    use App\Support\Format;
    use App\Support\Tanggal;

    $routeParams = $storeRoutes['params'];
    $orderUrl = route($storeRoutes['order'], $routeParams);
    $iklanUrl = route($storeRoutes['iklan'], $routeParams);
    $keuanganUrl = route($storeRoutes['keuangan'], $routeParams);
    $saldoUrl = route($storeRoutes['saldo'], $routeParams);
    $saldoCairUrl = route($storeRoutes['saldo_cair'], $routeParams);
    $saldoCairRoute = $storeRoutes['saldo_cair'];
    $storeLabel = $store === 'Semua Toko' ? 'Semua Toko' : 'Toko '.$store;
@endphp

@section('content')
<div class="space-y-5">

    <style>
        details > summary .saldo-chev { transition: transform .2s ease; }
        details[open] > summary .saldo-chev { transform: rotate(180deg); }
    </style>

    {{-- Tab navigasi --}}
    <div class="flex flex-wrap items-center gap-1 bg-white border border-slate-200 rounded-2xl p-1.5 shadow-sm w-fit">
        <a href="{{ $orderUrl }}"
           class="px-4 py-2 rounded-xl text-xs font-semibold transition text-slate-600 hover:bg-slate-100">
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
           class="px-4 py-2 rounded-xl text-xs font-semibold transition bg-emerald-600 text-white shadow-sm">
            <i class="fa-solid fa-money-bill-wave mr-1.5"></i>Saldo Cair
        </a>
    </div>

    {{-- Header --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-money-bill-wave"></i>
                </div>
                <div>
                    <h1 class="text-sm font-extrabold text-slate-900">Saldo Cair {{ $storeLabel }}</h1>
                    <p class="text-[11px] text-slate-500 mt-0.5">
                        Pesanan berstatus <strong>Completed</strong>
                        &middot; {{ Format::number($totals['packages']) }} paket
                        &middot; {{ Format::number($totals['pcs']) }} pcs
                        &middot; {{ count($days) }} hari
                    </p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-6">
                <div class="text-right">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Total Saldo Cair {{ $activeMonthKey ? Tanggal::monthLabel($activeMonthKey) : '' }}</div>
                    <div class="text-lg font-extrabold text-emerald-700">{{ Format::rupiah($totals['release']) }}</div>
                    <div class="text-[10px] text-slate-500">Semua bulan: {{ Format::rupiah($allTotals['release']) }}</div>
                </div>
                <div class="text-right pl-6 border-l border-slate-200">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Net Profit {{ $activeMonthKey ? Tanggal::monthLabel($activeMonthKey) : '' }}</div>
                    <div class="text-lg font-extrabold {{ $totals['net'] >= 0 ? 'text-indigo-700' : 'text-rose-600' }}">{{ Format::rupiah($totals['net']) }}</div>
                    <div class="text-[10px] text-slate-500">Semua bulan: {{ Format::rupiah($allTotals['net']) }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Filter bulan --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm space-y-3">
        <div class="flex flex-wrap items-center gap-2">
            <span class="text-xs font-semibold text-slate-600 mr-1 flex items-center gap-2">
                <i class="fa-solid fa-calendar-days text-slate-400"></i> Bulan
            </span>
            @forelse ($availableMonths as $monthOption)
                @php $isActiveMonth = $monthOption === $activeMonthKey; @endphp
                <a href="{{ route($saldoCairRoute, array_merge($routeParams, array_filter(['month' => $monthOption, 'date_from' => ($dateFrom ?? '') !== '' ? $dateFrom : null, 'date_to' => ($dateTo ?? '') !== '' ? $dateTo : null]))) }}"
                   class="px-3.5 py-2 rounded-xl text-xs font-bold transition {{ $isActiveMonth ? 'bg-slate-900 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                    {{ Tanggal::monthLabel($monthOption) }}
                </a>
            @empty
                <span class="text-xs text-slate-400">Belum ada bulan</span>
            @endforelse
        </div>
        <form action="{{ route($saldoCairRoute, $routeParams) }}" method="GET" class="flex flex-wrap items-center gap-2.5">
            <input type="hidden" name="month" value="{{ $activeMonthKey }}">
            <span class="text-xs font-semibold text-slate-600 flex items-center gap-2"><i class="fa-solid fa-calendar text-slate-400"></i> Tanggal</span>
            <input type="date" name="date_from" value="{{ $dateFrom ?? '' }}" class="px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white focus:outline-none focus:border-brand-500">
            <span class="text-xs text-slate-400">s/d</span>
            <input type="date" name="date_to" value="{{ $dateTo ?? '' }}" class="px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white focus:outline-none focus:border-brand-500">
            <button type="submit" class="px-3 py-2 rounded-xl bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700"><i class="fa-solid fa-filter mr-1"></i> Terapkan</button>
            @if (($dateFrom ?? '') !== '' || ($dateTo ?? '') !== '')
                <a href="{{ route($saldoCairRoute, array_merge($routeParams, array_filter(['month' => $activeMonthKey]))) }}" class="px-3 py-2 rounded-xl bg-slate-100 text-slate-600 text-xs font-semibold hover:bg-slate-200">Reset Tanggal</a>
            @endif
        </form>
    </div>

    @if (count($days) > 0)
        {{-- Ringkasan bulan aktif --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-3.5">
            <div class="bg-white rounded-2xl p-4 border border-emerald-200 shadow-sm">
                <div class="flex items-center justify-between mb-1.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-700">Saldo Cair</span>
                    <span class="w-7 h-7 rounded-lg flex items-center justify-center text-xs bg-emerald-100 text-emerald-700">
                        <i class="fa-solid fa-money-bill-wave"></i>
                    </span>
                </div>
                <div class="text-base font-extrabold text-emerald-700">{{ Format::rupiah($totals['release']) }}</div>
                <div class="text-[11px] text-slate-500 mt-1">{{ Format::number($totals['packages']) }} paket selesai</div>
            </div>

            <div class="bg-white rounded-2xl p-4 border {{ $totals['net'] >= 0 ? 'border-indigo-200' : 'border-rose-200' }} shadow-sm">
                <div class="flex items-center justify-between mb-1.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider {{ $totals['net'] >= 0 ? 'text-indigo-700' : 'text-rose-700' }}">Net Profit</span>
                    <span class="w-7 h-7 rounded-lg flex items-center justify-center text-xs {{ $totals['net'] >= 0 ? 'bg-indigo-100 text-indigo-700' : 'bg-rose-100 text-rose-700' }}">
                        <i class="fa-solid fa-sack-dollar"></i>
                    </span>
                </div>
                <div class="text-base font-extrabold {{ $totals['net'] >= 0 ? 'text-indigo-700' : 'text-rose-600' }}">{{ Format::rupiah($totals['net']) }}</div>
                <div class="text-[11px] text-slate-500 mt-1">Omset &minus; Iklan</div>
            </div>

            <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
                <div class="flex items-center justify-between mb-1.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Dana Kotor</span>
                    <span class="w-7 h-7 rounded-lg flex items-center justify-center text-xs bg-sky-100 text-sky-700">
                        <i class="fa-solid fa-coins"></i>
                    </span>
                </div>
                <div class="text-base font-extrabold text-slate-900">{{ Format::rupiah($totals['gross']) }}</div>
                <div class="text-[11px] text-slate-500 mt-1">{{ Format::number($totals['pcs']) }} pcs &middot; {{ Format::number($totals['rows']) }} baris</div>
            </div>

            <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
                <div class="flex items-center justify-between mb-1.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Potongan Admin</span>
                    <span class="w-7 h-7 rounded-lg flex items-center justify-center text-xs bg-rose-100 text-rose-700">
                        <i class="fa-solid fa-receipt"></i>
                    </span>
                </div>
                <div class="text-base font-extrabold text-rose-600">{{ Format::rupiah($totals['admin']) }}</div>
                <div class="text-[11px] text-slate-500 mt-1">
                    {{ $totals['gross'] > 0 ? number_format(($totals['admin'] / $totals['gross']) * 100, 1, ',', '.').'% dari dana kotor' : '0%' }}
                </div>
            </div>

            <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
                <div class="flex items-center justify-between mb-1.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Total HPP</span>
                    <span class="w-7 h-7 rounded-lg flex items-center justify-center text-xs bg-amber-100 text-amber-700">
                        <i class="fa-solid fa-cubes"></i>
                    </span>
                </div>
                <div class="text-base font-extrabold text-slate-900">{{ Format::rupiah($totals['hpp']) }}</div>
                <div class="text-[11px] text-slate-500 mt-1">Omset sblm iklan: {{ Format::rupiah($totals['omset']) }}</div>
            </div>

            <div class="bg-white rounded-2xl p-4 border border-fuchsia-200 shadow-sm">
                <div class="flex items-center justify-between mb-1.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-fuchsia-700">Porsi Iklan (Cair)</span>
                    <span class="w-7 h-7 rounded-lg flex items-center justify-center text-xs bg-fuchsia-100 text-fuchsia-700">
                        <i class="fa-solid fa-bullhorn"></i>
                    </span>
                </div>
                <div class="text-base font-extrabold text-fuchsia-700">{{ Format::rupiah($totals['ads']) }}</div>
                <div class="text-[11px] text-slate-500 mt-1">Alokasi iklan pesanan cair saja</div>
            </div>
        </div>

        {{-- Rincian harian --}}
        <div class="space-y-3">
            @foreach ($days as $day)
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                    <details class="saldo-group" @if ($loop->first) open @endif>
                        <summary class="list-none cursor-pointer px-5 py-3 flex flex-wrap items-center justify-between gap-3 hover:bg-slate-50">
                            <div class="flex items-center gap-3">
                                <span class="w-8 h-8 rounded-lg flex items-center justify-center text-xs bg-emerald-100 text-emerald-700">
                                    <i class="fa-solid fa-circle-check"></i>
                                </span>
                                <div>
                                    <div class="text-sm font-bold text-slate-900">{{ $day['label'] }}</div>
                                    <div class="text-[11px] text-slate-500">
                                        {{ Format::number($day['packages']) }} paket
                                        &middot; {{ Format::number($day['pcs']) }} pcs
                                        &middot; {{ Format::rupiah($day['gross']) }} dana kotor
                                        &middot; {{ Format::rupiah($day['hpp']) }} HPP
                                        @if ($day['ads'] > 0)
                                            &middot; {{ Format::rupiah($day['ads']) }} iklan
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <div class="flex items-center gap-4">
                                <div class="text-right">
                                    <div class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Saldo Cair</div>
                                    <div class="text-sm font-extrabold text-emerald-700">{{ Format::rupiah($day['release']) }}</div>
                                </div>
                                <div class="text-right pl-4 border-l border-slate-200">
                                    <div class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Net Profit</div>
                                    <div class="text-sm font-extrabold {{ $day['net'] >= 0 ? 'text-indigo-700' : 'text-rose-600' }}">{{ Format::rupiah($day['net']) }}</div>
                                </div>
                                <i class="fa-solid fa-chevron-down saldo-chev text-slate-400"></i>
                            </div>
                        </summary>

                        <div class="border-t border-slate-100">
                            @include('partials.saldo-table', ['rows' => $day['orders'], 'showStore' => $showStore])
                        </div>
                    </details>
                </div>
            @endforeach
        </div>
    @else
        <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center shadow-sm">
            <div class="w-16 h-16 rounded-2xl bg-emerald-50 text-emerald-500 flex items-center justify-center mx-auto mb-3">
                <i class="fa-solid fa-money-bill-wave text-2xl"></i>
            </div>
            <h3 class="text-sm font-bold text-slate-800">Belum ada saldo cair {{ $storeLabel }}</h3>
            <p class="text-xs text-slate-500 mt-1">Pesanan dengan status <strong>Completed</strong> akan otomatis muncul di sini.</p>
            <div class="flex flex-wrap items-center justify-center gap-2 mt-4">
                <a href="{{ route('bigseller.index') }}" class="px-4 py-2 rounded-xl bg-brand-600 text-white text-xs font-semibold hover:bg-brand-700">Upload BigSeller</a>
            </div>
        </div>
    @endif
</div>
@endsection
