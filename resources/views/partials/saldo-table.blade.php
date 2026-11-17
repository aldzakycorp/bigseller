@php
    use App\Support\Format;
    use App\Support\Tanggal;
@endphp

<div class="overflow-x-auto custom-scrollbar">
    <table class="w-full min-w-[860px] text-left text-xs">
        <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider text-[10px]">
            <tr>
                <th class="p-2.5">Waktu</th>
                <th class="p-2.5">No. Pesanan</th>
                @if ($showStore ?? false)
                    <th class="p-2.5">Toko</th>
                @endif
                <th class="p-2.5">SKU / Variasi</th>
                <th class="p-2.5">Metode</th>
                <th class="p-2.5 text-center">Qty</th>
                <th class="p-2.5 text-right">Dana Kotor</th>
                <th class="p-2.5 text-right">Admin</th>
                <th class="p-2.5 text-right">Pelepasan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $order)
                @php $method = strtoupper(trim((string) $order->metode_pembayaran)); @endphp
                <tr class="border-b border-slate-100 last:border-0 {{ $order->is_cancelled ? 'bg-rose-50/40 text-slate-400' : 'hover:bg-slate-50' }}">
                    <td class="p-2.5 whitespace-nowrap text-slate-500">
                        {{ Tanggal::label(Tanggal::key($order->waktu_pesanan)) }}
                        <span class="text-slate-400">{{ Tanggal::timeLabel($order->waktu_pesanan) }}</span>
                    </td>
                    <td class="p-2.5 font-mono text-[11px] text-slate-700">{{ $order->nomor_pesanan ?: '-' }}</td>
                    @if ($showStore ?? false)
                        <td class="p-2.5 text-[11px] text-slate-600">{{ $order->nama_toko ?: '-' }}</td>
                    @endif
                    <td class="p-2.5 text-[11px]">
                        <div class="font-semibold text-slate-700">{{ $order->sku ?: '-' }}</div>
                        <div class="text-slate-500">{{ $order->nama_variasi ?: ($order->nama_produk ?: '-') }}</div>
                    </td>
                    <td class="p-2.5">
                        <span class="px-2 py-0.5 rounded text-[10px] font-semibold {{ $method === 'COD' ? 'bg-amber-100 text-amber-700' : ($method === 'PREPAID' ? 'bg-indigo-100 text-indigo-700' : 'bg-slate-100 text-slate-600') }}">
                            {{ $method ?: '-' }}
                        </span>
                    </td>
                    <td class="p-2.5 text-center font-semibold text-slate-700">{{ $order->is_cancelled ? '-' : Format::number($order->isi) }}</td>
                    <td class="p-2.5 text-right text-slate-700">{{ $order->is_cancelled ? '-' : Format::rupiah($order->dana_kotor) }}</td>
                    <td class="p-2.5 text-right text-rose-600">{{ $order->is_cancelled ? '-' : Format::rupiah($order->admin) }}</td>
                    <td class="p-2.5 text-right font-semibold text-sky-700">{{ $order->is_cancelled ? '-' : Format::rupiah($order->pelepasan_dana) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ ($showStore ?? false) ? 9 : 8 }}" class="p-6 text-center text-slate-400">Tidak ada paket.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
