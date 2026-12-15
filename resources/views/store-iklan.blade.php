@extends('layouts.app')

@section('title', 'Iklan '.$store.' — BigSeller Processor')

@php
    use App\Support\Format;
    use App\Support\Tanggal;

    $orderUrl = route($storeRoutes['order'], $storeRoutes['params']);
    $iklanUrl = route($storeRoutes['iklan'], $storeRoutes['params']);
    $keuanganUrl = route($storeRoutes['keuangan'], $storeRoutes['params']);
    $saldoUrl = route($storeRoutes['saldo'], $storeRoutes['params']);
    $saldoCairUrl = route($storeRoutes['saldo_cair'], $storeRoutes['params']);
    $storeLabel = $store === 'Semua Toko' ? 'Semua Toko' : 'Toko '.$store;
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
           class="px-4 py-2 rounded-xl text-xs font-semibold transition bg-fuchsia-600 text-white shadow-sm">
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

    {{-- Header --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-fuchsia-100 text-fuchsia-600 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-bullhorn"></i>
                </div>
                <div>
                    <h1 class="text-sm font-extrabold text-slate-900">Iklan {{ $storeLabel }}</h1>
                    <p class="text-[11px] text-slate-500 mt-0.5">Rincian biaya iklan harian · {{ $totalRows }} baris · Total spend {{ Format::rupiah($totalSpend) }}</p>
                </div>
            </div>
            <a href="{{ route('ads.index') }}"
               class="px-3 py-2 rounded-xl text-xs font-semibold bg-fuchsia-50 text-fuchsia-700 hover:bg-fuchsia-100 transition flex items-center gap-1.5">
                <i class="fa-solid fa-upload"></i> Upload Iklan
            </a>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
        <form action="{{ $iklanUrl }}" method="GET" class="flex flex-wrap items-center gap-2.5">
            <span class="text-xs font-semibold text-slate-600 flex items-center gap-2">
                <i class="fa-solid fa-calendar text-slate-400"></i> Filter Tanggal
            </span>
            <input type="date" name="date_from" value="{{ $dateFrom ?? '' }}" class="px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white focus:outline-none focus:border-fuchsia-500">
            <span class="text-xs text-slate-400">s/d</span>
            <input type="date" name="date_to" value="{{ $dateTo ?? '' }}" class="px-3 py-2 rounded-xl border border-slate-200 text-xs bg-white focus:outline-none focus:border-fuchsia-500">
            <button type="submit" class="px-3 py-2 rounded-xl bg-fuchsia-600 text-white text-xs font-semibold hover:bg-fuchsia-700">
                <i class="fa-solid fa-filter mr-1"></i> Terapkan
            </button>
            @if (($dateFrom ?? '') !== '' || ($dateTo ?? '') !== '')
                <a href="{{ $iklanUrl }}" class="px-3 py-2 rounded-xl bg-slate-100 text-slate-600 text-xs font-semibold hover:bg-slate-200">
                    Reset Tanggal
                </a>
            @endif
        </form>
    </div>

    {{-- Tabel per bulan --}}
    @if (count($months) > 0)
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="divide-y divide-slate-100">
            @foreach ($months as $monthKey => $group)
                @php $gt = $group['totals']; @endphp
                <details @if ($loop->first) open @endif>
                    <summary class="px-5 py-3 cursor-pointer hover:bg-slate-50 transition-colors flex flex-wrap items-center justify-between gap-3 select-none">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-fuchsia-100 text-fuchsia-700 flex items-center justify-center shrink-0">
                                <i class="fa-regular fa-calendar-days text-sm"></i>
                            </div>
                            <div>
                                <div class="text-sm font-bold text-slate-900">{{ Tanggal::monthLabel($monthKey) }}</div>
                                <div class="text-[11px] text-slate-500">{{ Format::number($gt['count']) }} baris iklan</div>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 text-[11px]">
                            <span class="px-2 py-0.5 rounded-lg bg-fuchsia-50 text-fuchsia-700 font-bold">Spend {{ Format::rupiah($gt['cost']) }}</span>
                            <span class="px-2 py-0.5 rounded-lg bg-slate-100 text-slate-700 font-semibold">{{ Format::number($gt['sold']) }} pcs</span>
                            <span class="px-2 py-0.5 rounded-lg bg-slate-100 text-slate-700 font-semibold">ROAS {{ $gt['roas'] !== null ? number_format($gt['roas'], 2, ',', '.').'x' : '-' }}</span>
                            <i class="fa-solid fa-chevron-down chevron text-slate-400 ml-1"></i>
                        </div>
                    </summary>
                    <div class="overflow-x-auto custom-scrollbar max-h-[420px] border-t border-slate-100">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-800 text-white uppercase text-[11px] sticky top-0">
                                <tr>
                                    <th class="p-3">Tanggal</th>
                                    <th class="p-3 text-right bg-fuchsia-950">Biaya Iklan</th>
                                    <th class="p-3 text-center">Terjual (Pcs)</th>
                                    <th class="p-3 text-center">ROAS</th>
                                    <th class="p-3 text-right">Biaya / Pesanan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @foreach ($group['days'] as $day)
                                    <tr class="hover:bg-slate-50">
                                        <td class="p-3 font-semibold text-slate-700">{{ Tanggal::label($day['date']) }}</td>
                                        <td class="p-3 text-right font-extrabold text-fuchsia-700 bg-fuchsia-50/40">
                                            {{ Format::rupiah($day['cost']) }}
                                            <span class="block text-[10px] font-normal text-slate-400">{{ $day['rows'] }} baris</span>
                                        </td>
                                        <td class="p-3 text-center font-bold text-slate-800">{{ Format::number($day['sold']) }}</td>
                                        <td class="p-3 text-center font-bold text-emerald-700">{{ $day['roas'] !== null ? number_format($day['roas'], 2, ',', '.').'x' : '-' }}</td>
                                        <td class="p-3 text-right font-semibold text-slate-700">{{ $day['costPerOrder'] !== null ? Format::rupiah($day['costPerOrder']) : '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="bg-slate-100 font-bold border-t-2 border-slate-300 sticky bottom-0">
                                <tr>
                                    <td class="p-3 text-right text-[11px] text-slate-600 uppercase tracking-wider">Subtotal:</td>
                                    <td class="p-3 text-right text-fuchsia-700 font-extrabold">{{ Format::rupiah($gt['cost']) }}</td>
                                    <td class="p-3 text-center">{{ Format::number($gt['sold']) }} Pcs</td>
                                    <td class="p-3 text-center text-emerald-700">{{ $gt['roas'] !== null ? number_format($gt['roas'], 2, ',', '.').'x' : '-' }}</td>
                                    <td class="p-3 text-right">{{ $gt['costPerOrder'] !== null ? Format::rupiah($gt['costPerOrder']) : '-' }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </details>
            @endforeach
        </div>
    </div>
    @else
        <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center shadow-sm">
            <div class="w-14 h-14 rounded-2xl bg-fuchsia-50 text-fuchsia-400 flex items-center justify-center mx-auto mb-3">
                <i class="fa-solid fa-inbox text-2xl"></i>
            </div>
            <h3 class="text-sm font-bold text-slate-800">Belum ada data iklan {{ $storeLabel }}</h3>
            <p class="text-xs text-slate-500 mt-1">Upload file iklan dari halaman Upload Iklan.</p>
            <a href="{{ route('ads.index') }}" class="inline-flex items-center gap-2 mt-4 px-4 py-2 rounded-xl bg-fuchsia-600 text-white text-xs font-semibold hover:bg-fuchsia-700">
                <i class="fa-solid fa-upload"></i> Upload Iklan
            </a>
        </div>
    @endif

</div>
@endsection
