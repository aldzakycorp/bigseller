@extends('layouts.app')

@section('title', 'Database HPP — BigSeller Processor')

@php
    use App\Support\Format;
@endphp

@section('content')
<div class="space-y-6">
    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-4 pb-5 border-b border-slate-200">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-brand-600">Sheet: Database</span>
                <h2 class="text-xl font-bold text-slate-900 mt-0.5">Database HPP Berdasarkan Model &amp; Ukuran</h2>
                <p class="text-xs text-slate-500 mt-1">
                    Data ini digunakan oleh rumus <code class="bg-slate-100 px-1.5 py-0.5 rounded">INDEX/MATCH(fix_model &amp; size)</code> untuk menghitung kolom <strong>AA (HPP)</strong>. Perubahan tersimpan di database MySQL dan otomatis menghitung ulang seluruh pesanan.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <span class="px-3 py-1.5 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold">{{ $totalEntries }} Kombinasi Model/Size</span>
                <form action="{{ route('hpp.reset') }}" method="POST" onsubmit="return confirm('Reset database HPP ke nilai default Excel?')">
                    @csrf
                    <button class="px-3.5 py-2 rounded-xl border border-slate-300 hover:bg-slate-100 text-xs font-semibold text-slate-700 transition flex items-center gap-1.5">
                        <i class="fa-solid fa-rotate-left"></i> Reset ke Default Excel
                    </button>
                </form>
            </div>
        </div>

        <div class="mt-5 bg-indigo-50/70 border border-indigo-100 rounded-xl p-4">
            <h3 class="text-xs font-bold uppercase tracking-wider text-indigo-950 mb-3 flex items-center gap-1.5">
                <i class="fa-solid fa-plus-circle text-brand-600"></i> Tambah / Update Harga HPP Baru
            </h3>
            <form action="{{ route('hpp.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                @csrf
                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Nama Model (Contoh: Hoodie, Kaos, Jaket)</label>
                    <input type="text" name="model" required placeholder="Misal: Hoodie" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs focus:outline-none focus:border-brand-500 bg-white">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Ukuran / Size (Contoh: S, M, L, XL, 2XL)</label>
                    <input type="text" name="size" required placeholder="Misal: 7XL" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs uppercase focus:outline-none focus:border-brand-500 bg-white">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Harga HPP Satuan (Rp)</label>
                    <input type="number" name="hpp" min="1" step="1" required placeholder="Misal: 85000" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs focus:outline-none focus:border-brand-500 bg-white">
                </div>
                <div class="flex items-end">
                    <button class="w-full py-2 px-4 rounded-lg bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs transition shadow-sm">
                        <i class="fa-solid fa-floppy-disk mr-1.5"></i> Simpan ke Database
                    </button>
                </div>
            </form>
        </div>

        <div class="mt-6 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            @forelse ($grouped as $modelName => $items)
                <div class="border border-slate-200 rounded-xl overflow-hidden bg-slate-50/50 flex flex-col">
                    <div class="bg-slate-800 text-white px-3.5 py-2.5 flex items-center justify-between">
                        <span class="font-bold text-xs uppercase tracking-wider">{{ $modelName }}</span>
                        <span class="text-[11px] bg-white/15 px-2 py-0.5 rounded-md">{{ $items->count() }} Ukuran</span>
                    </div>
                    <div class="divide-y divide-slate-200 bg-white flex-1">
                        @foreach ($items as $item)
                            <div class="px-3.5 py-2 flex items-center justify-between gap-2 hover:bg-slate-50">
                                <span class="px-2 py-0.5 rounded bg-indigo-50 text-brand-700 font-bold text-xs font-mono min-w-[44px] text-center">{{ $item->size }}</span>
                                <div class="flex items-center gap-1.5">
                                    <span class="text-xs text-slate-400">Rp</span>
                                    <input type="number" value="{{ round($item->hpp) }}" min="0" step="1"
                                        onchange="updateHppPrice({{ $item->id }}, this.value)"
                                        class="w-24 px-2 py-1 text-right text-xs font-bold border border-slate-200 rounded-lg focus:outline-none focus:border-brand-500">
                                    <form action="{{ route('hpp.destroy', $item) }}" method="POST" onsubmit="return confirm('Hapus ukuran ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="text-slate-300 hover:text-rose-600 p-1" title="Hapus ukuran ini">
                                            <i class="fa-solid fa-trash-can text-xs"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="col-span-full p-8 text-center text-slate-400 border border-dashed border-slate-300 rounded-xl">
                    Database HPP masih kosong. Tambahkan model &amp; ukuran di atas atau klik Reset ke Default Excel.
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    async function updateHppPrice(id, value) {
        try {
            await sendJson(`{{ url('/hpp') }}/${id}`, 'PATCH', { hpp: Number(value) });
            showToast('HPP diperbarui dan pesanan dihitung ulang.', 'info');
            setTimeout(() => location.reload(), 300);
        } catch (e) {
            showToast('Gagal memperbarui HPP: ' + e.message, 'error');
        }
    }
</script>
@endpush
