@extends('layouts.app')

@section('title', 'Upload Iklan — BigSeller Processor')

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
                <div class="w-10 h-10 rounded-xl bg-fuchsia-100 text-fuchsia-600 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-bullhorn"></i>
                </div>
                <div>
                    <h1 class="text-sm font-extrabold text-slate-900">Upload File Iklan</h1>
                    <p class="text-[11px] text-slate-500 mt-0.5">
                        Toko terdeteksi otomatis dari username/nama iklan:
                        @foreach ($stores as $store)
                            <span class="font-mono text-indigo-700">{{ $store->ads_name ?: $store->name }}</span> &rarr; {{ $store->name }}@if (! $loop->last) &nbsp;&middot;&nbsp; @endif
                        @endforeach
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-2 text-[11px] text-slate-500">
                <span class="px-2.5 py-1 rounded-lg bg-fuchsia-50 text-fuchsia-700 font-semibold">
                    <i class="fa-solid fa-database mr-1"></i>{{ $totalAds }} baris iklan tersimpan
                </span>
            </div>
        </div>

        <form action="{{ route('ads.import') }}" method="POST" enctype="multipart/form-data" id="adsUploadForm">
            @csrf
            <div id="adsDropZone"
                 class="border-2 border-dashed border-fuchsia-300 hover:border-fuchsia-500 rounded-xl p-7 text-center transition-all cursor-pointer bg-fuchsia-50/40 hover:bg-fuchsia-50/80"
                 onclick="document.getElementById('adsFileInput').click()"
                 ondragover="event.preventDefault(); this.classList.add('border-fuchsia-500','bg-fuchsia-50/80')"
                 ondragleave="this.classList.remove('border-fuchsia-500','bg-fuchsia-50/80')"
                 ondrop="handleAdsDrop(event)">
                <input type="file" id="adsFileInput" name="ads_files[]"
                       accept=".csv,.xlsx,.xls" multiple class="hidden"
                       onchange="handleAdsFileSelect(this)">
                <div class="w-12 h-12 rounded-full bg-fuchsia-100 text-fuchsia-600 flex items-center justify-center mx-auto mb-2.5">
                    <i class="fa-solid fa-file-arrow-up text-xl"></i>
                </div>
                <p class="text-sm font-bold text-slate-800">Klik atau seret file ke sini</p>
                <p class="text-xs text-slate-500 mt-1">Format: .csv · .xlsx · .xls &nbsp;·&nbsp; Bisa pilih beberapa file sekaligus</p>
                <div id="adsFileList" class="mt-3 space-y-1 hidden"></div>
            </div>
        </form>
    </div>

    {{-- ── Rincian Iklan Harian ────────────────────────────────────────────── --}}
    @if (count($months) > 0)
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <h2 class="text-sm font-bold text-slate-900">Rincian Iklan Harian</h2>
                <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-fuchsia-100 text-fuchsia-700">{{ $records->count() }} Baris</span>
            </div>
            <div class="flex flex-wrap items-center gap-1.5">
                <a href="{{ route('ads.index') }}"
                   class="px-3 py-1.5 rounded-lg text-xs font-bold transition {{ $storeFilter === 'ALL' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                    Semua
                </a>
                @foreach ($stores as $store)
                    <a href="{{ route('ads.index', ['store' => $store->slug]) }}"
                       class="px-3 py-1.5 rounded-lg text-xs font-bold transition {{ $storeFilter === $store->slug ? 'bg-fuchsia-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        {{ $store->name }}
                    </a>
                @endforeach
            </div>
        </div>

        <div class="divide-y divide-slate-100">
            @foreach ($months as $monthKey => $group)
                @php $groupTotals = $group['totals']; @endphp
                <details @if ($loop->first) open @endif>
                    <summary class="px-5 py-3 cursor-pointer hover:bg-slate-50 transition-colors flex flex-wrap items-center justify-between gap-3 select-none">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-fuchsia-100 text-fuchsia-700 flex items-center justify-center shrink-0">
                                <i class="fa-regular fa-calendar-days text-sm"></i>
                            </div>
                            <div>
                                <div class="text-sm font-bold text-slate-900">{{ Tanggal::monthLabel($monthKey) }}</div>
                                <div class="text-[11px] text-slate-500">{{ Format::number($groupTotals['count']) }} baris iklan</div>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 text-[11px]">
                            <span class="px-2 py-0.5 rounded-lg bg-fuchsia-50 text-fuchsia-700 font-bold">Spend {{ Format::rupiah($groupTotals['cost']) }}</span>
                            <span class="px-2 py-0.5 rounded-lg bg-slate-100 text-slate-700 font-semibold">{{ Format::number($groupTotals['sold']) }} pcs</span>
                            <span class="px-2 py-0.5 rounded-lg bg-slate-100 text-slate-700 font-semibold">ROAS {{ $groupTotals['roas'] !== null ? number_format($groupTotals['roas'], 2, ',', '.').'x' : '-' }}</span>
                            <span class="px-2 py-0.5 rounded-lg bg-slate-100 text-slate-700 font-semibold">Biaya/Pesanan {{ $groupTotals['costPerOrder'] !== null ? Format::rupiah($groupTotals['costPerOrder']) : '-' }}</span>
                            <i class="fa-solid fa-chevron-down chevron text-slate-400 ml-1"></i>
                        </div>
                    </summary>

                    <div class="overflow-x-auto custom-scrollbar max-h-[420px] border-t border-slate-100">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead class="bg-slate-800 text-white uppercase text-[11px] sticky top-0">
                                <tr>
                                    <th class="p-3 border-r border-slate-700">Tanggal</th>
                                    <th class="p-3 border-r border-slate-700">Toko</th>
                                    <th class="p-3 border-r border-slate-700 text-right bg-fuchsia-950">Biaya Iklan</th>
                                    <th class="p-3 border-r border-slate-700 text-center">Terjual (Pcs)</th>
                                    <th class="p-3 border-r border-slate-700 text-center">ROAS</th>
                                    <th class="p-3 text-right">Biaya / Pesanan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @foreach ($group['days'] as $day)
                                    @php
                                        $badgeClass = match($day['store']) {
                                            'Collection' => 'bg-indigo-100 text-indigo-800',
                                            'Clothes'    => 'bg-emerald-100 text-emerald-800',
                                            'H&H'        => 'bg-amber-100 text-amber-800',
                                            default      => 'bg-slate-100 text-slate-700',
                                        };
                                    @endphp
                                    <tr class="hover:bg-slate-50">
                                        <td class="p-3 border-r border-slate-100 font-semibold text-slate-700">{{ Tanggal::label($day['date']) }}</td>
                                        <td class="p-3 border-r border-slate-100">
                                            <span class="px-2 py-0.5 rounded-md font-bold text-[11px] {{ $badgeClass }}">{{ $day['store'] }}</span>
                                        </td>
                                        <td class="p-3 border-r border-slate-100 text-right font-extrabold text-fuchsia-700 bg-fuchsia-50/40">
                                            {{ Format::rupiah($day['cost']) }}
                                            <span class="block text-[10px] font-normal text-slate-400">{{ $day['rows'] }} baris</span>
                                        </td>
                                        <td class="p-3 border-r border-slate-100 text-center font-bold text-slate-800">{{ Format::number($day['sold']) }}</td>
                                        <td class="p-3 border-r border-slate-100 text-center font-bold text-emerald-700">{{ $day['roas'] !== null ? number_format($day['roas'], 2, ',', '.').'x' : '-' }}</td>
                                        <td class="p-3 text-right font-semibold text-slate-700">{{ $day['costPerOrder'] !== null ? Format::rupiah($day['costPerOrder']) : '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="bg-slate-100 font-bold text-slate-900 border-t-2 border-slate-300 sticky bottom-0">
                                <tr>
                                    <td colspan="2" class="p-3 text-right uppercase tracking-wider text-[11px] text-slate-600">Subtotal {{ Tanggal::monthLabel($monthKey) }}:</td>
                                    <td class="p-3 text-right text-fuchsia-700 font-extrabold">{{ Format::rupiah($groupTotals['cost']) }}</td>
                                    <td class="p-3 text-center">{{ Format::number($groupTotals['sold']) }} Pcs</td>
                                    <td class="p-3 text-center text-emerald-700">{{ $groupTotals['roas'] !== null ? number_format($groupTotals['roas'], 2, ',', '.').'x' : '-' }}</td>
                                    <td class="p-3 text-right text-slate-800">{{ $groupTotals['costPerOrder'] !== null ? Format::rupiah($groupTotals['costPerOrder']) : '-' }}</td>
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
            <h3 class="text-sm font-bold text-slate-800">Belum ada data iklan</h3>
            <p class="text-xs text-slate-500 mt-1">Upload file iklan dari toko yang terdaftar untuk melihat rincian di sini.</p>
        </div>
    @endif

</div>
@endsection

@push('scripts')
<script>
    function handleAdsFileSelect(input) {
        if (input.files && input.files.length > 0) {
            showAdsFiles(input.files);
            document.getElementById('adsUploadForm').submit();
        }
    }

    function handleAdsDrop(event) {
        event.preventDefault();
        const zone = document.getElementById('adsDropZone');
        zone.classList.remove('border-fuchsia-500', 'bg-fuchsia-50/80');

        const transfer = new DataTransfer();
        for (const file of event.dataTransfer.files) transfer.items.add(file);
        const input = document.getElementById('adsFileInput');
        input.files = transfer.files;
        showAdsFiles(input.files);
        document.getElementById('adsUploadForm').submit();
    }

    function showAdsFiles(files) {
        const list = document.getElementById('adsFileList');
        list.innerHTML = '';
        list.classList.remove('hidden');
        for (const file of files) {
            const item = document.createElement('div');
            item.className = 'flex items-center gap-2 bg-white border border-fuchsia-200 rounded-lg px-3 py-1.5 text-xs text-slate-700';
            item.innerHTML = `<i class="fa-solid fa-file-csv text-fuchsia-500 shrink-0"></i>
                              <span class="truncate font-semibold">${file.name}</span>
                              <span class="ml-auto text-slate-400 shrink-0">${(file.size/1024).toFixed(1)} KB</span>`;
            list.appendChild(item);
        }
    }
</script>
@endpush
