@extends('layouts.app')

@section('title', 'Upload BigSeller — BigSeller Processor')

@php
    use App\Support\Format;
    use App\Support\Tanggal;
@endphp

@section('content')
<div class="space-y-5">

    {{-- ── Upload ─────────────────────────────────────────────────────────── --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-brand-100 text-brand-600 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-file-excel"></i>
                </div>
                <div>
                    <h1 class="text-sm font-extrabold text-slate-900">Upload Data Pesanan BigSeller</h1>
                    <p class="text-[11px] text-slate-500 mt-0.5">Format .xlsx / .xls / .csv hasil ekspor BigSeller (kolom A–Q). Kolom R–AB dihitung otomatis.</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('orders.template') }}" class="px-3 py-2 rounded-xl text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 transition flex items-center gap-1.5">
                    <i class="fa-solid fa-download"></i> Template
                </a>
                <a href="{{ route('orders.export') }}" class="px-3 py-2 rounded-xl text-xs font-semibold bg-emerald-600 hover:bg-emerald-700 text-white transition flex items-center gap-1.5">
                    <i class="fa-solid fa-file-export"></i> Download Hasil
                </a>
            </div>
        </div>

        <form action="{{ route('orders.import') }}" method="POST" enctype="multipart/form-data" id="bigsellerForm">
            @csrf
            <div class="border-2 border-dashed border-brand-300 hover:border-brand-500 rounded-xl p-8 text-center transition-all cursor-pointer bg-brand-50/40 hover:bg-brand-50/80"
                 onclick="document.getElementById('bigsellerFileInput').click()"
                 ondragover="event.preventDefault(); this.classList.add('border-brand-500','bg-brand-50/80')"
                 ondragleave="this.classList.remove('border-brand-500','bg-brand-50/80')"
                 ondrop="handleBigsellerDrop(event)">
                <input type="file" id="bigsellerFileInput" name="order_file"
                       accept=".xlsx,.xls,.csv" class="hidden"
                       onchange="handleBigsellerSelect(this)">
                <div class="w-12 h-12 rounded-full bg-brand-100 text-brand-600 flex items-center justify-center mx-auto mb-2.5">
                    <i class="fa-solid fa-file-arrow-up text-xl"></i>
                </div>
                <p class="text-sm font-bold text-slate-800">Klik atau seret file ke sini</p>
                <p class="text-xs text-slate-500 mt-1">Format: .xlsx · .xls · .csv</p>
                <div id="bigsellerFileInfo" class="mt-3 hidden">
                    <div id="bigsellerFileName" class="flex items-center gap-2 bg-white border border-brand-200 rounded-lg px-3 py-2 text-xs text-slate-700 text-left max-w-sm mx-auto">
                        <i class="fa-solid fa-file-excel text-brand-500 shrink-0"></i>
                        <span class="truncate font-semibold name"></span>
                        <span class="ml-auto text-slate-400 shrink-0 size"></span>
                    </div>
                </div>
            </div>
        </form>

        <p class="mt-3 text-[11px] text-amber-700 bg-amber-50 border border-amber-200 rounded-xl px-3 py-2">
            <i class="fa-solid fa-triangle-exclamation mr-1"></i>
            Upload baru hanya menambah data baru dan memperbarui baris yang berubah. Data lama yang tidak berubah tetap disimpan, lalu HPP, pelepasan dana, dan omset dihitung ulang.
        </p>
    </div>

    {{-- ── Ringkasan ───────────────────────────────────────────────────────── --}}
    @if ($totals['rows'] > 0)
    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-3">
        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">Total Baris</span>
            <span class="text-xl font-extrabold text-slate-900">{{ Format::number($totals['rows']) }}</span>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">Pesanan Unik</span>
            <span class="text-xl font-extrabold text-slate-900">{{ Format::number($totals['orderCount']) }}</span>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">Total Pcs</span>
            <span class="text-xl font-extrabold text-slate-900">{{ Format::number($totals['pcs']) }}</span>
        </div>
        <div class="bg-emerald-50 rounded-2xl p-4 border border-emerald-200 shadow-sm">
            <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-700 block">Omset</span>
            <span class="text-base font-extrabold text-emerald-700">{{ Format::rupiah($totals['omset']) }}</span>
        </div>
        @if ($totals['cancelled'] > 0)
        <div class="bg-rose-50 rounded-2xl p-4 border border-rose-200 shadow-sm">
            <span class="text-[10px] font-bold uppercase tracking-wider text-rose-600 block">Dibatalkan</span>
            <span class="text-xl font-extrabold text-rose-600">{{ Format::number($totals['cancelled']) }}</span>
        </div>
        @endif
        @if ($totals['missing'] > 0)
        <div class="bg-amber-50 rounded-2xl p-4 border border-amber-200 shadow-sm">
            <span class="text-[10px] font-bold uppercase tracking-wider text-amber-700 block">HPP Kosong</span>
            <span class="text-xl font-extrabold text-amber-700">{{ Format::number($totals['missing']) }}</span>
        </div>
        @endif
    </div>

    {{-- Per toko --}}
    <div class="flex flex-wrap gap-2">
        @foreach ($byStore as $storeName => $storeCount)
            @if ($storeCount > 0)
            <div class="flex items-center gap-2 bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs shadow-sm">
                <span class="w-2 h-2 rounded-full {{ $storeName === 'Lainnya' ? 'bg-slate-400' : 'bg-brand-500' }}"></span>
                <span class="font-semibold text-slate-700">{{ $storeName }}</span>
                <span class="font-bold text-slate-900">{{ Format::number($storeCount) }} baris</span>
            </div>
            @endif
        @endforeach
    </div>
    @endif

    {{-- ── Rekap per Bulan ─────────────────────────────────────────────────── --}}
    @if (count($months) > 0)
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                <i class="fa-regular fa-calendar-days text-brand-600"></i> Rekap Pesanan per Bulan
            </h2>
            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-brand-100 text-brand-700">{{ count($months) }} Bulan</span>
        </div>

        <div class="divide-y divide-slate-100">
            @foreach ($months as $monthKey => $group)
                @php
                    $metrics  = $group['metrics'];
                    $dateOrders = $group['orders'];
                @endphp
                <details @if ($loop->first) open @endif>
                    <summary class="px-5 py-3 cursor-pointer hover:bg-slate-50 transition-colors flex flex-wrap items-center justify-between gap-3 select-none">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center shrink-0">
                                <i class="fa-regular fa-calendar text-sm"></i>
                            </div>
                            <div>
                                <div class="text-sm font-bold text-slate-900">{{ Tanggal::monthLabel($monthKey) }}</div>
                                <div class="text-[11px] text-slate-500">
                                    {{ $group['days'] }} tanggal &middot; {{ Format::number($metrics['rows']) }} baris &middot; {{ Format::number($metrics['orderCount']) }} pesanan &middot; {{ Format::number($metrics['pcs']) }} pcs
                                </div>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 text-[11px]">
                            <span class="px-2 py-0.5 rounded-lg bg-emerald-50 text-emerald-700 font-semibold">Omset {{ Format::rupiah($metrics['omset']) }}</span>
                            @if ($metrics['cancelled'] > 0)
                                <span class="px-2 py-0.5 rounded-lg bg-rose-50 text-rose-600 font-semibold">{{ Format::number($metrics['cancelled']) }} batal</span>
                            @endif
                            @if ($metrics['missing'] > 0)
                                <span class="px-2 py-0.5 rounded-lg bg-amber-50 text-amber-700 font-semibold">{{ Format::number($metrics['missing']) }} HPP kosong</span>
                            @endif
                            <i class="fa-solid fa-chevron-down chevron text-slate-400 ml-1"></i>
                        </div>
                    </summary>

                    <div class="px-4 pb-4 border-t border-slate-100">
                        <div class="overflow-x-auto custom-scrollbar max-h-96 border border-slate-200 rounded-xl mt-3">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-800 text-white sticky top-0 z-10 uppercase tracking-wider text-[10px]">
                                    <tr>
                                        <th class="p-2.5">Waktu</th>
                                        <th class="p-2.5">No. Pesanan</th>
                                        <th class="p-2.5">Toko</th>
                                        <th class="p-2.5 min-w-[200px]">Produk / SKU</th>
                                        <th class="p-2.5">Model</th>
                                        <th class="p-2.5">Size</th>
                                        <th class="p-2.5 text-center">Qty</th>
                                        <th class="p-2.5 text-right">HPP</th>
                                        <th class="p-2.5 text-right">Omset</th>
                                        <th class="p-2.5">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($dateOrders as $order)
                                        <tr class="border-b border-slate-100 last:border-0 {{ $order->is_cancelled ? 'bg-rose-50/40 text-slate-400' : 'hover:bg-slate-50' }}">
                                            <td class="p-2.5 whitespace-nowrap text-slate-500">{{ $order->waktu_pesanan }}</td>
                                            <td class="p-2.5 font-mono text-[11px] text-slate-700">{{ $order->nomor_pesanan ?: '-' }}</td>
                                            <td class="p-2.5 font-semibold text-slate-700 whitespace-nowrap">{{ $order->nama_toko ?: '-' }}</td>
                                            <td class="p-2.5">
                                                <div class="font-semibold text-slate-800 line-clamp-1">{{ $order->nama_produk ?: '-' }}</div>
                                                <div class="text-[10px] text-slate-400 font-mono">{{ $order->sku ?: '-' }}</div>
                                            </td>
                                            <td class="p-2.5">
                                                @if ($order->fix_model)
                                                    <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 font-semibold">{{ $order->fix_model }}</span>
                                                @else
                                                    <span class="text-slate-400">-</span>
                                                @endif
                                            </td>
                                            <td class="p-2.5 font-semibold text-slate-700">{{ $order->size ?: '-' }}</td>
                                            <td class="p-2.5 text-center font-bold text-slate-800">{{ Format::number($order->isi) }}</td>
                                            <td class="p-2.5 text-right text-amber-700 font-semibold">{{ $order->missing_hpp || ! $order->dana_kotor ? '-' : Format::rupiah($order->hpp) }}</td>
                                            <td class="p-2.5 text-right font-bold {{ $order->omset >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">{{ $order->is_cancelled || ! $order->dana_kotor ? '-' : Format::rupiah($order->omset) }}</td>
                                            <td class="p-2.5">
                                                @if ($order->is_cancelled)
                                                    <span class="px-2 py-0.5 rounded bg-rose-100 text-rose-700 font-semibold text-[10px]">{{ strtoupper(trim((string) $order->status_marketplace)) === 'UNPAID' ? 'Unpaid' : 'Batal' }}</span>
                                                @else
                                                    <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-700 font-semibold text-[10px]">{{ $order->status_marketplace ?: 'Aktif' }}</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </details>
            @endforeach
        </div>
    </div>
    @else
        <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center shadow-sm">
            <div class="w-14 h-14 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3">
                <i class="fa-solid fa-inbox text-2xl"></i>
            </div>
            <h3 class="text-sm font-bold text-slate-800">Belum ada data pesanan</h3>
            <p class="text-xs text-slate-500 mt-1">Upload file BigSeller di atas untuk mulai melihat rekap bulanan.</p>
        </div>
    @endif

</div>
@endsection

@push('scripts')
<script>
    function handleBigsellerSelect(input) {
        if (input.files && input.files[0]) {
            showBigsellerFile(input.files[0]);
            document.getElementById('bigsellerForm').submit();
        }
    }

    function handleBigsellerDrop(event) {
        event.preventDefault();
        event.currentTarget.classList.remove('border-brand-500', 'bg-brand-50/80');
        const transfer = new DataTransfer();
        for (const file of event.dataTransfer.files) transfer.items.add(file);
        const input = document.getElementById('bigsellerFileInput');
        input.files = transfer.files;
        if (input.files[0]) {
            showBigsellerFile(input.files[0]);
            document.getElementById('bigsellerForm').submit();
        }
    }

    function showBigsellerFile(file) {
        const info = document.getElementById('bigsellerFileInfo');
        info.classList.remove('hidden');
        info.querySelector('.name').textContent = file.name;
        info.querySelector('.size').textContent = (file.size / 1024).toFixed(1) + ' KB';
    }
</script>
@endpush
