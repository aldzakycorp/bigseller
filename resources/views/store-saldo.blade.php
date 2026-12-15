@extends('layouts.app')

@section('title', 'Saldo '.$store.' — BigSeller Processor')

@php
    use App\Support\Format;
    use App\Support\Tanggal;

    $routeParams = $storeRoutes['params'];
    $orderUrl = route($storeRoutes['order'], $routeParams);
    $iklanUrl = route($storeRoutes['iklan'], $routeParams);
    $keuanganUrl = route($storeRoutes['keuangan'], $routeParams);
    $saldoUrl = route($storeRoutes['saldo'], $routeParams);
    $saldoCairUrl = route($storeRoutes['saldo_cair'], $routeParams);
    $saldoRoute = $storeRoutes['saldo'];
    $storeLabel = $store === 'Semua Toko' ? 'Semua Toko' : 'Toko '.$store;

    $statusStyles = [
        'SHIPPING'     => ['icon' => 'fa-truck-fast', 'badge' => 'bg-sky-100 text-sky-700'],
        'COMPLETED'    => ['icon' => 'fa-circle-check', 'badge' => 'bg-emerald-100 text-emerald-700'],
        'PROCESSED'    => ['icon' => 'fa-box-open', 'badge' => 'bg-indigo-100 text-indigo-700'],
        'UNPAID'       => ['icon' => 'fa-hourglass-half', 'badge' => 'bg-rose-100 text-rose-700'],
        'CANCELLATION' => ['icon' => 'fa-ban', 'badge' => 'bg-rose-100 text-rose-700'],
        'TANPA STATUS' => ['icon' => 'fa-circle-question', 'badge' => 'bg-slate-100 text-slate-600'],
    ];
@endphp

@section('content')
<div class="space-y-5">

    <style>
        details > summary .saldo-chev { transition: transform .2s ease; }
        details[open] > summary .saldo-chev { transform: rotate(180deg); }
    </style>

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
           class="px-4 py-2 rounded-xl text-xs font-semibold transition text-slate-600 hover:bg-slate-100">
            <i class="fa-solid fa-wallet mr-1.5"></i>Keuangan
        </a>
        <a href="{{ $saldoUrl }}"
           class="px-4 py-2 rounded-xl text-xs font-semibold transition bg-brand-600 text-white shadow-sm">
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
                <div class="w-10 h-10 rounded-xl bg-teal-100 text-teal-600 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-scale-balanced"></i>
                </div>
                <div>
                    <h1 class="text-sm font-extrabold text-slate-900">Saldo {{ $storeLabel }}</h1>
                    <p class="text-[11px] text-slate-500 mt-0.5">
                        Paket dikelompokkan berdasarkan status
                        &middot; {{ Format::number($totals['packages']) }} paket
                        &middot; {{ Format::number($totals['rows']) }} baris
                        &middot; {{ Format::rupiah($totals['gross']) }} dana kotor
                    </p>
                </div>
            </div>
            <div class="text-right">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Total Pelepasan Dana</div>
                <div class="text-lg font-extrabold text-sky-700">{{ Format::rupiah($settlementRelease) }}</div>
                <div class="text-[10px] text-slate-500">Shipping + Processed</div>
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
                <a href="{{ route($saldoRoute, array_merge($routeParams, array_filter(['month' => $monthOption, 'date_from' => ($dateFrom ?? '') !== '' ? $dateFrom : null, 'date_to' => ($dateTo ?? '') !== '' ? $dateTo : null]))) }}"
                   class="px-3.5 py-2 rounded-xl text-xs font-bold transition {{ $isActiveMonth ? 'bg-slate-900 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                    {{ Tanggal::monthLabel($monthOption) }}
                </a>
            @empty
                <span class="text-xs text-slate-400">Belum ada bulan</span>
            @endforelse
        </div>
        <form action="{{ route($saldoRoute, $routeParams) }}" method="GET" class="flex flex-wrap items-center gap-2.5">
            <input type="hidden" name="month" value="{{ $activeMonthKey }}">
            <span class="text-xs font-semibold text-slate-600 flex items-center gap-2"><i class="fa-solid fa-calendar text-slate-400"></i> Tanggal</span>
            <input type="date" name="date_from" value="{{ $dateFrom ?? '' }}" class="px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white focus:outline-none focus:border-brand-500">
            <span class="text-xs text-slate-400">s/d</span>
            <input type="date" name="date_to" value="{{ $dateTo ?? '' }}" class="px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white focus:outline-none focus:border-brand-500">
            <button type="submit" class="px-3 py-2 rounded-xl bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700"><i class="fa-solid fa-filter mr-1"></i> Terapkan</button>
            @if (($dateFrom ?? '') !== '' || ($dateTo ?? '') !== '')
                <a href="{{ route($saldoRoute, array_merge($routeParams, array_filter(['month' => $activeMonthKey]))) }}" class="px-3 py-2 rounded-xl bg-slate-100 text-slate-600 text-xs font-semibold hover:bg-slate-200">Reset Tanggal</a>
            @endif
        </form>
    </div>

    @if (count($groups) > 0)
        {{-- Ringkasan status --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-3.5">
            @foreach ($groups as $group)
                @php $style = $statusStyles[$group['key']] ?? ['icon' => 'fa-tag', 'badge' => 'bg-slate-100 text-slate-600']; @endphp
                <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
                    <div class="flex items-center justify-between mb-1.5">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">{{ $group['label'] }}</span>
                        <span class="w-7 h-7 rounded-lg flex items-center justify-center text-xs {{ $style['badge'] }}">
                            <i class="fa-solid {{ $style['icon'] }}"></i>
                        </span>
                    </div>
                    <div class="text-base font-extrabold text-slate-900">{{ Format::number($group['packages']) }} paket</div>
                    <div class="text-[11px] text-slate-500 mt-1">{{ Format::number($group['pcs']) }} pcs &middot; {{ Format::number($group['rows']) }} baris</div>
                    <div class="mt-2 pt-2 border-t border-slate-100 space-y-0.5 text-[11px]">
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500">Dana kotor</span>
                            <span class="font-semibold text-slate-700">{{ Format::rupiah($group['gross']) }}</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500">Pelepasan</span>
                            <span class="font-semibold text-sky-700">{{ Format::rupiah($group['release']) }}</span>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Detail paket per status --}}
        <div class="space-y-3">
            @foreach ($groups as $group)
                @php
                    $style = $statusStyles[$group['key']] ?? ['icon' => 'fa-tag', 'badge' => 'bg-slate-100 text-slate-600'];
                    $isShipping = $group['key'] === 'SHIPPING';
                @endphp
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                    <details class="saldo-group" @if ($isShipping) open @endif>
                        <summary class="list-none cursor-pointer px-5 py-3 flex items-center justify-between gap-3 hover:bg-slate-50">
                            <div class="flex items-center gap-3">
                                <span class="w-8 h-8 rounded-lg flex items-center justify-center text-xs {{ $style['badge'] }}">
                                    <i class="fa-solid {{ $style['icon'] }}"></i>
                                </span>
                                <div>
                                    <div class="text-sm font-bold text-slate-900">{{ $group['label'] }}</div>
                                    <div class="text-[11px] text-slate-500">
                                        {{ Format::number($group['packages']) }} paket
                                        &middot; {{ Format::number($group['pcs']) }} pcs
                                        &middot; {{ Format::rupiah($group['gross']) }} dana kotor
                                        &middot; {{ Format::rupiah($group['release']) }} pelepasan
                                    </div>
                                </div>
                            </div>
                            <i class="fa-solid fa-chevron-down saldo-chev text-slate-400"></i>
                        </summary>

                        <div class="border-t border-slate-100">
                            @if ($isShipping && ! empty($group['payGroups']))
                                @foreach ($group['payGroups'] as $payGroup)
                                    @php
                                        $payBadge = match ($payGroup['key']) {
                                            'COD'     => 'bg-amber-100 text-amber-700',
                                            'PREPAID' => 'bg-indigo-100 text-indigo-700',
                                            default   => 'bg-slate-100 text-slate-600',
                                        };
                                    @endphp
                                    <details class="saldo-pay border-b border-slate-100 last:border-0">
                                        <summary class="list-none cursor-pointer px-5 py-2.5 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70 hover:bg-slate-100">
                                            <div class="flex items-center gap-2">
                                                <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $payBadge }}">{{ $payGroup['label'] }}</span>
                                                <span class="text-[11px] text-slate-500">{{ Format::number($payGroup['packages']) }} paket &middot; {{ Format::number($payGroup['pcs']) }} pcs</span>
                                            </div>
                                            <div class="flex items-center gap-3">
                                                <span class="text-[11px] text-slate-600">
                                                    Dana kotor <strong class="text-slate-800">{{ Format::rupiah($payGroup['gross']) }}</strong>
                                                    &middot; Pelepasan <strong class="text-sky-700">{{ Format::rupiah($payGroup['release']) }}</strong>
                                                </span>
                                                <i class="fa-solid fa-chevron-down saldo-chev text-[10px] text-slate-400"></i>
                                            </div>
                                        </summary>
                                        @include('partials.saldo-table', ['rows' => $payGroup['orders'], 'showStore' => $showStore])
                                    </details>
                                @endforeach
                            @else
                                @include('partials.saldo-table', ['rows' => $group['orders'], 'showStore' => $showStore])
                            @endif
                        </div>
                    </details>
                </div>
            @endforeach
        </div>
    @else
        <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center shadow-sm">
            <div class="w-16 h-16 rounded-2xl bg-teal-50 text-teal-500 flex items-center justify-center mx-auto mb-3">
                <i class="fa-solid fa-scale-balanced text-2xl"></i>
            </div>
            <h3 class="text-sm font-bold text-slate-800">Belum ada paket {{ $storeLabel }}</h3>
            <p class="text-xs text-slate-500 mt-1">Upload file BigSeller untuk mulai melihat saldo per status.</p>
            <div class="flex flex-wrap items-center justify-center gap-2 mt-4">
                <a href="{{ route('bigseller.index') }}" class="px-4 py-2 rounded-xl bg-brand-600 text-white text-xs font-semibold hover:bg-brand-700">Upload BigSeller</a>
            </div>
        </div>
    @endif
</div>
@endsection
