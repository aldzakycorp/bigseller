@extends('layouts.app')

@section('title', 'Keuangan '.$store.' — BigSeller Processor')

@php
    use App\Support\Format;
    use App\Support\Tanggal;

    $routeParams = $storeRoutes['params'];
    $orderUrl = route($storeRoutes['order'], $routeParams);
    $iklanUrl = route($storeRoutes['iklan'], $routeParams);
    $keuanganUrl = route($storeRoutes['keuangan'], $routeParams);
    $saldoUrl = route($storeRoutes['saldo'], $routeParams);
    $saldoCairUrl = route($storeRoutes['saldo_cair'], $routeParams);
    $keuanganRoute = $storeRoutes['keuangan'];
    $storeLabel = $store === 'Semua Toko' ? 'Semua Toko' : 'Toko '.$store;

    $activeMetrics = $activeMonth['metrics'] ?? $totals;
    $activeDays    = $activeMonth['days'] ?? 0;
    $perDay = function ($value, bool $money = true) use ($activeDays): ?string {
        if ($activeDays <= 0) {
            return null;
        }

        $average = $value / $activeDays;

        return ($money ? Format::rupiah($average) : number_format($average, 1, ',', '.')).' /hari';
    };
@endphp

@section('content')
<div class="space-y-5">

    {{-- Tab navigasi --}}
    <div class="flex items-center gap-1 bg-white border border-slate-200 rounded-2xl p-1.5 shadow-sm w-fit">
        <a href="{{ $orderUrl }}"
           class="px-4 py-2 rounded-xl text-xs font-semibold transition text-slate-600 hover:bg-slate-100">
            <i class="fa-solid fa-box mr-1.5"></i>Order
        </a>
        <a href="{{ $iklanUrl }}"
           class="px-4 py-2 rounded-xl text-xs font-semibold transition text-slate-600 hover:bg-slate-100">
            <i class="fa-solid fa-bullhorn mr-1.5"></i>Iklan
        </a>
        <a href="{{ $keuanganUrl }}"
           class="px-4 py-2 rounded-xl text-xs font-semibold transition bg-brand-600 text-white shadow-sm">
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

    {{-- Header --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-brand-100 text-brand-600 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-wallet"></i>
                </div>
                <div>
                    <h1 class="text-sm font-extrabold text-slate-900">Keuangan {{ $storeLabel }}</h1>
                    <p class="text-[11px] text-slate-500 mt-0.5">
                        Rekap omset, HPP &amp; biaya iklan per bulan
                        &middot; {{ Format::number($totals['pcs']) }} pcs
                        &middot; {{ Format::number($totals['orderCount']) }} pesanan
                        &middot; {{ Format::number($totalDays) }} hari
                    </p>
                </div>
            </div>
            <div class="text-right">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Net Profit Keseluruhan</div>
                <div class="text-lg font-extrabold {{ $totals['net'] >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                    {{ Format::rupiah($totals['net']) }}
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
                <a href="{{ route($keuanganRoute, array_merge($routeParams, array_filter(['month' => $monthOption, 'date_from' => ($dateFrom ?? '') !== '' ? $dateFrom : null, 'date_to' => ($dateTo ?? '') !== '' ? $dateTo : null]))) }}"
                   class="px-3.5 py-2 rounded-xl text-xs font-bold transition {{ $isActiveMonth ? 'bg-slate-900 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                    {{ Tanggal::monthLabel($monthOption) }}
                </a>
            @empty
                <span class="text-xs text-slate-400">Belum ada bulan</span>
            @endforelse
        </div>

        <form action="{{ route($keuanganRoute, $routeParams) }}" method="GET" class="flex flex-wrap items-center gap-2.5">
            <input type="hidden" name="month" value="{{ $activeMonthKey }}">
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
                <a href="{{ route($keuanganRoute, array_merge($routeParams, array_filter(['month' => $activeMonthKey]))) }}" class="px-3 py-2 rounded-xl bg-slate-100 text-slate-600 text-xs font-semibold hover:bg-slate-200">
                    Reset Tanggal
                </a>
            @endif
        </form>
    </div>

    @if ($activeMonth)
        {{-- Ringkasan bulan aktif --}}
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-7 gap-3.5">
            <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
                <div class="flex items-center justify-between text-slate-400 mb-1.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Dana Kotor</span>
                    <i class="fa-solid fa-coins text-indigo-600 bg-indigo-50 p-2 rounded-lg text-xs"></i>
                </div>
                <div class="text-base font-extrabold text-slate-900">{{ Format::rupiah($activeMetrics['gross']) }}</div>
                <div class="text-[11px] text-slate-500 mt-1">≈ {{ $perDay($activeMetrics['gross']) ?? '-' }}</div>
            </div>

            <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
                <div class="flex items-center justify-between text-slate-400 mb-1.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Admin</span>
                    <i class="fa-solid fa-scissors text-rose-600 bg-rose-50 p-2 rounded-lg text-xs"></i>
                </div>
                <div class="text-base font-extrabold text-rose-600">{{ Format::rupiah($activeMetrics['admin']) }}</div>
                <div class="text-[11px] text-slate-500 mt-1">≈ {{ $perDay($activeMetrics['admin']) ?? '-' }}</div>
            </div>

            <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
                <div class="flex items-center justify-between text-slate-400 mb-1.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Pelepasan Dana</span>
                    <i class="fa-solid fa-wallet text-sky-600 bg-sky-50 p-2 rounded-lg text-xs"></i>
                </div>
                <div class="text-base font-extrabold text-sky-700">{{ Format::rupiah($activeMetrics['release']) }}</div>
                <div class="text-[11px] text-slate-500 mt-1">≈ {{ $perDay($activeMetrics['release']) ?? '-' }}</div>
            </div>

            <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
                <div class="flex items-center justify-between text-slate-400 mb-1.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">HPP</span>
                    <i class="fa-solid fa-boxes-stacked text-amber-600 bg-amber-50 p-2 rounded-lg text-xs"></i>
                </div>
                <div class="text-base font-extrabold text-amber-700">{{ Format::rupiah($activeMetrics['hpp']) }}</div>
                <div class="text-[11px] text-slate-500 mt-1">≈ {{ $perDay($activeMetrics['hpp']) ?? '-' }}</div>
                @if ($activeMetrics['missing'] > 0)
                    <div class="text-[11px] text-amber-600 mt-1 font-semibold">{{ Format::number($activeMetrics['missing']) }} HPP kosong</div>
                @endif
            </div>

            <div class="bg-white rounded-2xl p-4 border border-fuchsia-200 shadow-sm">
                <div class="flex items-center justify-between mb-1.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-fuchsia-700">Biaya Iklan</span>
                    <i class="fa-solid fa-bullhorn text-fuchsia-600 bg-fuchsia-50 p-2 rounded-lg text-xs"></i>
                </div>
                <div class="text-base font-extrabold text-fuchsia-700">{{ Format::rupiah($activeMetrics['ads']) }}</div>
                <div class="text-[11px] text-slate-500 mt-1">≈ {{ $perDay($activeMetrics['ads']) ?? '-' }}</div>
                <div class="text-[11px] text-slate-500 mt-0.5">{{ Format::number($activeMetrics['adRows']) }} baris iklan</div>
            </div>

            <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
                <div class="flex items-center justify-between text-slate-400 mb-1.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Omset</span>
                    <i class="fa-solid fa-chart-line text-emerald-600 bg-emerald-50 p-2 rounded-lg text-xs"></i>
                </div>
                <div class="text-base font-extrabold text-emerald-700">{{ Format::rupiah($activeMetrics['omset']) }}</div>
                <div class="text-[11px] text-slate-500 mt-1">≈ {{ $perDay($activeMetrics['omset']) ?? '-' }}</div>
                <div class="text-[11px] text-slate-500 mt-0.5">{{ Format::number($activeMetrics['pcs']) }} pcs</div>
            </div>

            <div class="bg-gradient-to-br from-slate-900 to-slate-700 rounded-2xl p-4 text-white shadow-sm">
                <div class="flex items-center justify-between mb-1.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-300">Net Profit</span>
                    <i class="fa-solid fa-sack-dollar text-emerald-300 bg-white/10 p-2 rounded-lg text-xs"></i>
                </div>
                <div class="text-base font-extrabold {{ $activeMetrics['net'] >= 0 ? 'text-emerald-300' : 'text-rose-300' }}">{{ Format::rupiah($activeMetrics['net']) }}</div>
                <div class="text-[11px] text-slate-300 mt-1">≈ {{ $perDay($activeMetrics['net']) ?? '-' }}</div>
                <div class="text-[11px] text-slate-300 mt-0.5">Omset - Iklan</div>
            </div>
        </div>
    @endif

    {{-- Tabel rekapitulasi per bulan --}}
    @if (count($months) > 0)
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-3 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-table-columns text-brand-600"></i>
                    <h2 class="text-sm font-bold text-slate-900">Rekap Keuangan per Bulan</h2>
                </div>
                <span class="text-[11px] text-slate-500">{{ count($months) }} bulan</span>
            </div>

            <div class="overflow-x-auto custom-scrollbar">
                <table class="w-full min-w-[980px] text-left text-xs">
                    <thead class="bg-slate-800 text-white uppercase tracking-wider text-[10px]">
                        <tr>
                            <th class="p-3">Bulan</th>
                            <th class="p-3 text-right">Hari</th>
                            <th class="p-3 text-right">Qty</th>
                            <th class="p-3 text-right">Dana Kotor</th>
                            <th class="p-3 text-right">Admin</th>
                            <th class="p-3 text-right">Pelepasan</th>
                            <th class="p-3 text-right">HPP</th>
                            <th class="p-3 text-right">Iklan</th>
                            <th class="p-3 text-right">Omset</th>
                            <th class="p-3 text-right">Net Profit</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($months as $monthKey => $group)
                            @php
                                $m = $group['metrics'];
                                $isActive = $monthKey === $activeMonthKey;
                                $d = $group['days'] ?? 0;
                                $avg = fn ($value, bool $money = true) => $d > 0
                                    ? (($money ? Format::rupiah($value / $d) : number_format($value / $d, 1, ',', '.')).' /hari')
                                    : null;
                            @endphp
                            <tr class="border-b border-slate-100 last:border-0 {{ $isActive ? 'bg-brand-50/60' : 'hover:bg-slate-50' }}">
                                <td class="p-3">
                                    <a href="{{ route($keuanganRoute, array_merge($routeParams, ['month' => $monthKey])) }}" class="font-bold {{ $isActive ? 'text-brand-700' : 'text-slate-800 hover:text-brand-700' }}">
                                        {{ Tanggal::monthLabel($monthKey) }}
                                    </a>
                                    <span class="block text-[10px] text-slate-400">{{ Format::number($m['orderCount']) }} pesanan &middot; {{ Format::number($m['adRows']) }} iklan &middot; {{ Format::number($d) }} hari</span>
                                </td>
                                <td class="p-3 text-right font-semibold text-slate-600">{{ Format::number($d) }}</td>
                                <td class="p-3 text-right font-semibold text-slate-700">
                                    {{ Format::number($m['pcs']) }}
                                    @if ($avg($m['pcs'], false))<span class="block text-[10px] font-normal text-slate-400">≈ {{ $avg($m['pcs'], false) }}</span>@endif
                                </td>
                                <td class="p-3 text-right text-slate-700">
                                    {{ Format::rupiah($m['gross']) }}
                                    @if ($avg($m['gross']))<span class="block text-[10px] text-slate-400">≈ {{ $avg($m['gross']) }}</span>@endif
                                </td>
                                <td class="p-3 text-right text-rose-600">
                                    {{ Format::rupiah($m['admin']) }}
                                    @if ($avg($m['admin']))<span class="block text-[10px] text-slate-400">≈ {{ $avg($m['admin']) }}</span>@endif
                                </td>
                                <td class="p-3 text-right text-sky-700">
                                    {{ Format::rupiah($m['release']) }}
                                    @if ($avg($m['release']))<span class="block text-[10px] text-slate-400">≈ {{ $avg($m['release']) }}</span>@endif
                                </td>
                                <td class="p-3 text-right text-amber-700">
                                    {{ Format::rupiah($m['hpp']) }}
                                    @if ($avg($m['hpp']))<span class="block text-[10px] text-slate-400">≈ {{ $avg($m['hpp']) }}</span>@endif
                                    @if ($m['missing'] > 0)
                                        <span class="block text-[10px] text-amber-600 font-semibold">{{ Format::number($m['missing']) }} kosong</span>
                                    @endif
                                </td>
                                <td class="p-3 text-right text-fuchsia-700">
                                    {{ Format::rupiah($m['ads']) }}
                                    @if ($avg($m['ads']))<span class="block text-[10px] text-slate-400">≈ {{ $avg($m['ads']) }}</span>@endif
                                </td>
                                <td class="p-3 text-right font-bold text-emerald-700">
                                    {{ Format::rupiah($m['omset']) }}
                                    @if ($avg($m['omset']))<span class="block text-[10px] font-normal text-slate-400">≈ {{ $avg($m['omset']) }}</span>@endif
                                </td>
                                <td class="p-3 text-right font-extrabold {{ $m['net'] >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                                    {{ Format::rupiah($m['net']) }}
                                    @if ($avg($m['net']))<span class="block text-[10px] font-normal text-slate-400">≈ {{ $avg($m['net']) }}</span>@endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-slate-100 font-bold border-t-2 border-slate-300">
                        @php
                            $totalAvg = fn ($value, bool $money = true) => $totalDays > 0
                                ? (($money ? Format::rupiah($value / $totalDays) : number_format($value / $totalDays, 1, ',', '.')).' /hari')
                                : null;
                        @endphp
                        <tr>
                            <td class="p-3 uppercase tracking-wider text-[11px] text-slate-600">Total Keseluruhan</td>
                            <td class="p-3 text-right text-slate-600">{{ Format::number($totalDays) }}</td>
                            <td class="p-3 text-right">
                                {{ Format::number($totals['pcs']) }}
                                @if ($totalAvg($totals['pcs'], false))<span class="block text-[10px] font-normal text-slate-500">≈ {{ $totalAvg($totals['pcs'], false) }}</span>@endif
                            </td>
                            <td class="p-3 text-right text-slate-800">
                                {{ Format::rupiah($totals['gross']) }}
                                @if ($totalAvg($totals['gross']))<span class="block text-[10px] font-normal text-slate-500">≈ {{ $totalAvg($totals['gross']) }}</span>@endif
                            </td>
                            <td class="p-3 text-right text-rose-600">
                                {{ Format::rupiah($totals['admin']) }}
                                @if ($totalAvg($totals['admin']))<span class="block text-[10px] font-normal text-slate-500">≈ {{ $totalAvg($totals['admin']) }}</span>@endif
                            </td>
                            <td class="p-3 text-right text-sky-700">
                                {{ Format::rupiah($totals['release']) }}
                                @if ($totalAvg($totals['release']))<span class="block text-[10px] font-normal text-slate-500">≈ {{ $totalAvg($totals['release']) }}</span>@endif
                            </td>
                            <td class="p-3 text-right text-amber-700">
                                {{ Format::rupiah($totals['hpp']) }}
                                @if ($totalAvg($totals['hpp']))<span class="block text-[10px] font-normal text-slate-500">≈ {{ $totalAvg($totals['hpp']) }}</span>@endif
                            </td>
                            <td class="p-3 text-right text-fuchsia-700">
                                {{ Format::rupiah($totals['ads']) }}
                                @if ($totalAvg($totals['ads']))<span class="block text-[10px] font-normal text-slate-500">≈ {{ $totalAvg($totals['ads']) }}</span>@endif
                            </td>
                            <td class="p-3 text-right text-emerald-700">
                                {{ Format::rupiah($totals['omset']) }}
                                @if ($totalAvg($totals['omset']))<span class="block text-[10px] font-normal text-slate-500">≈ {{ $totalAvg($totals['omset']) }}</span>@endif
                            </td>
                            <td class="p-3 text-right text-[13px] {{ $totals['net'] >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                                {{ Format::rupiah($totals['net']) }}
                                @if ($totalAvg($totals['net']))<span class="block text-[10px] font-normal text-slate-500">≈ {{ $totalAvg($totals['net']) }}</span>@endif
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    @else
        <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center shadow-sm">
            <div class="w-16 h-16 rounded-2xl bg-brand-50 text-brand-500 flex items-center justify-center mx-auto mb-3">
                <i class="fa-solid fa-wallet text-2xl"></i>
            </div>
            <h3 class="text-sm font-bold text-slate-800">Belum ada data keuangan {{ $storeLabel }}</h3>
            <p class="text-xs text-slate-500 mt-1">Upload file BigSeller dan iklan untuk mulai melihat rekap keuangan.</p>
            <div class="flex flex-wrap items-center justify-center gap-2 mt-4">
                <a href="{{ route('bigseller.index') }}" class="px-4 py-2 rounded-xl bg-brand-600 text-white text-xs font-semibold hover:bg-brand-700">Upload BigSeller</a>
                <a href="{{ route('ads.index', $storeRoutes['params']) }}" class="px-4 py-2 rounded-xl bg-fuchsia-50 text-fuchsia-700 text-xs font-semibold hover:bg-fuchsia-100">Upload Iklan</a>
            </div>
        </div>
    @endif

</div>
@endsection
