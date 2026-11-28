@extends('layouts.app')

@section('title', 'Pengaturan — BigSeller Processor')

@php
    use App\Support\Format;
@endphp

@section('content')
<div class="space-y-5">

    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="flex items-start gap-3">
                <div class="w-11 h-11 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-gear"></i>
                </div>
                <div>
                    <h1 class="text-base font-bold text-slate-900">Pengaturan Data</h1>
                    <p class="text-xs text-slate-500 mt-1 max-w-2xl">Kelola dan bersihkan data yang tersimpan di database. Tindakan di halaman ini bersifat permanen.</p>
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <span class="px-3 py-1.5 rounded-xl bg-slate-100 text-slate-700 text-[11px] font-semibold">
                    <i class="fa-solid fa-file-excel text-brand-600 mr-1"></i>{{ Format::number($orderCount) }} baris pesanan
                </span>
                <span class="px-3 py-1.5 rounded-xl bg-fuchsia-50 text-fuchsia-700 text-[11px] font-semibold">
                    <i class="fa-solid fa-bullhorn mr-1"></i>{{ Format::number($adCount) }} baris iklan
                </span>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-store"></i>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Toko &amp; Menu Sidebar</h2>
                    <p class="text-xs text-slate-500 mt-1 max-w-2xl">Ubah nama menu toko, nama BigSeller, dan nama iklan. Nama BigSeller dipakai untuk mencocokkan kolom Nama Toko pada file pesanan. Nama Iklan dipakai untuk mendeteksi toko dari file iklan.</p>
                </div>
            </div>
        </div>

        <form action="{{ route('settings.stores.store') }}" method="POST" class="mt-4 rounded-xl border border-dashed border-slate-300 bg-slate-50/60 p-3">
            @csrf
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-2">Tambah Toko Baru</p>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-2.5">
                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Nama Toko (menu)</label>
                    <input type="text" name="name" value="{{ old('name') }}" required maxlength="100"
                           class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs focus:outline-none focus:border-brand-500 bg-white">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Nama BigSeller</label>
                    <input type="text" name="bigseller_name" value="{{ old('bigseller_name') }}" required maxlength="100"
                           class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs focus:outline-none focus:border-brand-500 bg-white">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Nama Iklan</label>
                    <input type="text" name="ads_name" value="{{ old('ads_name') }}" required maxlength="100"
                           class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs focus:outline-none focus:border-brand-500 bg-white">
                </div>
                <div class="flex items-end">
                    <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-semibold transition flex items-center justify-center gap-2">
                        <i class="fa-solid fa-plus"></i> Tambah Toko
                    </button>
                </div>
            </div>
        </form>

        <div class="mt-4 space-y-3">
            @foreach ($stores as $store)
                @php $stat = $storeStats[$store->id]; @endphp
                <div class="rounded-xl border border-slate-200 p-3">
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-2.5 items-end">
                        <form action="{{ route('settings.stores.update', $store) }}" method="POST" class="contents">
                            @csrf
                            @method('PATCH')
                            <div class="lg:col-span-3">
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Nama Toko (menu)</label>
                                <input type="text" name="name" value="{{ $store->name }}" required maxlength="100"
                                       class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs focus:outline-none focus:border-brand-500 bg-white">
                            </div>
                            <div class="lg:col-span-3">
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Nama BigSeller</label>
                                <input type="text" name="bigseller_name" value="{{ $store->bigseller_name ?: $store->name }}" required maxlength="100"
                                       class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs focus:outline-none focus:border-brand-500 bg-white">
                            </div>
                            <div class="lg:col-span-3">
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Nama Iklan</label>
                                <input type="text" name="ads_name" value="{{ $store->ads_name ?: $store->name }}" required maxlength="100"
                                       class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs focus:outline-none focus:border-brand-500 bg-white">
                            </div>
                            <div class="lg:col-span-2">
                                <button type="submit" class="w-full py-2 px-3 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition flex items-center justify-center gap-1.5">
                                    <i class="fa-solid fa-floppy-disk"></i> Simpan
                                </button>
                            </div>
                        </form>
                        <div class="lg:col-span-1 flex flex-col items-stretch gap-1">
                            <span class="text-[10px] text-slate-400 text-center">{{ \App\Support\Format::number($stat['orders']) }} pesanan</span>
                            <span class="text-[10px] text-slate-400 text-center">{{ \App\Support\Format::number($stat['ads']) }} iklan</span>
                            <form action="{{ route('settings.stores.destroy', $store) }}" method="POST"
                                  onsubmit="return confirm('Hapus toko {{ $store->name }} beserta {{ $stat['orders'] }} pesanan dan {{ $stat['ads'] }} iklan? Tindakan ini tidak dapat dibatalkan.')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="w-full py-2 px-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-semibold transition" title="Hapus toko">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-barcode"></i>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Pembacaan Model dari SKU</h2>
                    <p class="text-xs text-slate-500 mt-1 max-w-2xl">
                        Tentukan kata kunci pada kolom <strong>SKU (D)</strong> yang menandakan sebuah model. Aturan di sini
                        diprioritaskan sebelum kata kunci bawaan (Hoodie, Sweater, Pendek, Panjang) saat mengisi
                        <strong>model2</strong>.
                    </p>
                    <p class="text-[11px] text-slate-400 mt-1">
                        Contoh: kata kunci <code class="bg-slate-100 px-1.5 py-0.5 rounded text-slate-700">HD</code>
                        → model <strong>Hoodie</strong>, sehingga SKU
                        <code class="bg-slate-100 px-1.5 py-0.5 rounded text-slate-700">HD-HITAM-L</code>
                        terbaca sebagai Hoodie. Kata kunci terpanjang diutamakan.
                    </p>
                </div>
            </div>
            <span class="text-xs px-2 py-0.5 bg-slate-100 text-slate-600 rounded-md font-medium">{{ $skuModelRules->count() }} aturan</span>
        </div>

        @error('sku_keyword')
            <p class="mt-3 text-[11px] text-rose-600 bg-rose-50 border border-rose-200 rounded-lg px-3 py-2">
                <i class="fa-solid fa-circle-exclamation mr-1"></i>{{ $message }}
            </p>
        @enderror

        <datalist id="sku-model-options">
            @foreach ($skuModelOptions as $modelOption)
                <option value="{{ $modelOption }}"></option>
            @endforeach
        </datalist>

        <form action="{{ route('settings.sku-rules.store') }}" method="POST" class="mt-4 rounded-xl border border-dashed border-slate-300 bg-slate-50/60 p-3">
            @csrf
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-2">Tambah Aturan SKU</p>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-2.5">
                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Kata kunci di SKU</label>
                    <input type="text" name="sku_keyword" value="{{ old('sku_keyword') }}" required maxlength="50" placeholder="cth: HD"
                           class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs focus:outline-none focus:border-brand-500 bg-white">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Model</label>
                    <input type="text" name="sku_model" value="{{ old('sku_model') }}" required maxlength="100" list="sku-model-options" placeholder="cth: Hoodie"
                           class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs focus:outline-none focus:border-brand-500 bg-white">
                </div>
                <div class="md:col-span-2 flex items-end">
                    <button type="submit" class="w-full md:w-auto py-2.5 px-4 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-semibold transition flex items-center justify-center gap-2">
                        <i class="fa-solid fa-plus"></i> Tambah Aturan
                    </button>
                </div>
            </div>
        </form>

        @if ($skuModelRules->isEmpty())
            <div class="mt-4 rounded-xl border border-dashed border-slate-300 bg-slate-50 p-4 text-center">
                <p class="text-xs text-slate-500">Belum ada aturan SKU. Tanpa aturan, model tetap dibaca memakai kata kunci bawaan dan daftar model di Database HPP.</p>
            </div>
        @else
            <div class="mt-4 space-y-3">
                @foreach ($skuModelRules as $rule)
                    <div class="rounded-xl border border-slate-200 p-3">
                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-2.5 items-end">
                            <form action="{{ route('settings.sku-rules.update', $rule) }}" method="POST" class="contents">
                                @csrf
                                @method('PATCH')
                                <div class="lg:col-span-4">
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Kata kunci di SKU</label>
                                    <input type="text" name="sku_keyword" value="{{ $rule->keyword }}" required maxlength="50"
                                           class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs focus:outline-none focus:border-brand-500 bg-white">
                                </div>
                                <div class="lg:col-span-4">
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Model</label>
                                    <input type="text" name="sku_model" value="{{ $rule->model }}" required maxlength="100" list="sku-model-options"
                                           class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs focus:outline-none focus:border-brand-500 bg-white">
                                </div>
                                <div class="lg:col-span-2">
                                    <button type="submit" class="w-full py-2 px-3 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition flex items-center justify-center gap-1.5">
                                        <i class="fa-solid fa-floppy-disk"></i> Simpan
                                    </button>
                                </div>
                            </form>
                            <div class="lg:col-span-2">
                                <form action="{{ route('settings.sku-rules.destroy', $rule) }}" method="POST"
                                      onsubmit="return confirm('Hapus aturan {{ $rule->keyword }} → {{ $rule->model }}? Pesanan akan dihitung ulang.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="w-full py-2 px-3 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-semibold transition flex items-center justify-center gap-1.5">
                                        <i class="fa-solid fa-trash-can"></i> Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-sliders"></i>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Pengaturan Kalkulasi</h2>
                    <p class="text-xs text-slate-500 mt-1 max-w-2xl">
                        Rumus default mengikuti 100% file Excel Anda:
                        <code class="bg-slate-100 px-1.5 py-0.5 rounded text-slate-700">admin = (Biaya Pengelolaan / SUMIF(No.Pesanan, isi)) * isi</code>.
                    </p>
                </div>
            </div>
            <span class="text-xs px-2 py-0.5 bg-slate-100 text-slate-600 rounded-md font-medium">Kolom A s/d AB</span>
        </div>

        <form action="{{ route('settings.update') }}" method="POST" class="mt-4 grid grid-cols-1 lg:grid-cols-2 gap-3">
            @csrf
            <label class="flex items-start gap-2.5 cursor-pointer select-none rounded-xl border border-slate-200 bg-slate-50 p-3.5">
                <input type="checkbox" name="include_trx_fee" value="1" onchange="this.form.submit()" @checked($includeTrxFee) class="mt-0.5 rounded text-brand-600 focus:ring-brand-500">
                <span class="text-xs text-slate-700">
                    <strong>Sertakan Biaya Transaksi (Kolom J)</strong> ke dalam potongan Admin
                    <span class="block text-[11px] text-slate-400 mt-0.5">Default Excel: Tidak dicentang (Hanya Biaya Pengelolaan / Kolom I)</span>
                </span>
            </label>
            <label class="flex items-start gap-2.5 cursor-pointer select-none rounded-xl border border-slate-200 bg-slate-50 p-3.5">
                <input type="checkbox" name="include_shop_voucher" value="1" onchange="this.form.submit()" @checked($includeShopVoucher) class="mt-0.5 rounded text-brand-600 focus:ring-brand-500">
                <span class="text-xs text-slate-700">
                    <strong>Sertakan Voucher Toko (Kolom K)</strong> sebagai pengurang Pelepasan Dana
                    <span class="block text-[11px] text-slate-400 mt-0.5">Default Excel: Tidak dicentang</span>
                </span>
            </label>
        </form>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        {{-- Kosongkan Semua Pesanan --}}
        <div class="bg-white rounded-2xl border border-rose-200 p-5 shadow-sm flex flex-col justify-between gap-4">
            <div>
                <div class="flex items-center gap-2.5">
                    <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-trash-can"></i>
                    </div>
                    <h2 class="text-sm font-bold text-slate-900">Kosongkan Pesanan</h2>
                </div>
                <p class="text-xs text-slate-500 mt-3">Hapus semua atau per toko. Data iklan tidak terpengaruh.</p>
                <p class="text-[11px] text-rose-600 bg-rose-50 border border-rose-200 rounded-lg px-3 py-2 mt-3">
                    <i class="fa-solid fa-triangle-exclamation mr-1"></i>Tindakan ini tidak dapat dibatalkan.
                </p>
            </div>
            <div class="space-y-2">
                {{-- Per toko --}}
                @foreach ($stores as $store)
                    @php $stat = $storeStats[$store->id]; @endphp
                    <form action="{{ route('orders.clear.store') }}" method="POST"
                          onsubmit="return confirm('Hapus {{ $stat['orders'] }} baris pesanan toko {{ $store->name }}? Tidak dapat dibatalkan.')">
                        @csrf
                        <input type="hidden" name="store_id" value="{{ $store->id }}">
                        <button class="w-full py-2 px-3 rounded-xl bg-slate-100 hover:bg-rose-50 hover:text-rose-700 hover:border-rose-300 border border-slate-200 text-slate-700 text-xs font-semibold transition flex items-center justify-between gap-2">
                            <span class="flex items-center gap-2">
                                <i class="fa-solid fa-store text-slate-400 text-[11px]"></i>
                                {{ $store->name }}
                            </span>
                            <span class="text-[11px] {{ $stat['orders'] > 0 ? 'text-rose-600 font-bold' : 'text-slate-400' }}">
                                {{ Format::number($stat['orders']) }} baris
                            </span>
                        </button>
                    </form>
                @endforeach
                {{-- Hapus semua --}}
                <form action="{{ route('orders.clear') }}" method="POST"
                      onsubmit="return confirm('Kosongkan SELURUH {{ Format::number($orderCount) }} baris pesanan? Tindakan ini tidak dapat dibatalkan.')">
                    @csrf
                    <button class="w-full py-2.5 px-4 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold transition flex items-center justify-between gap-2">
                        <span class="flex items-center gap-2">
                            <i class="fa-solid fa-trash-can"></i> Kosongkan Semua
                        </span>
                        <span class="text-[11px] text-rose-200">{{ Format::number($orderCount) }} baris total</span>
                    </button>
                </form>
            </div>
        </div>

        {{-- Reset Iklan --}}
        <div class="bg-white rounded-2xl border border-rose-200 p-5 shadow-sm flex flex-col justify-between gap-4">
            <div>
                <div class="flex items-center gap-2.5">
                    <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-bullhorn"></i>
                    </div>
                    <h2 class="text-sm font-bold text-slate-900">Reset Data Iklan</h2>
                </div>
                <p class="text-xs text-slate-500 mt-3">Hapus semua atau per toko.</p>
                <p class="text-[11px] text-rose-600 bg-rose-50 border border-rose-200 rounded-lg px-3 py-2 mt-3">
                    <i class="fa-solid fa-triangle-exclamation mr-1"></i>Tindakan ini tidak dapat dibatalkan.
                </p>
            </div>
            <div class="space-y-2">
                {{-- Per toko --}}
                @foreach ($stores as $store)
                    @php $stat = $storeStats[$store->id]; @endphp
                    <form action="{{ route('ads.clear.store') }}" method="POST"
                          onsubmit="return confirm('Hapus {{ $stat['ads'] }} baris iklan toko {{ $store->name }}? Tidak dapat dibatalkan.')">
                        @csrf
                        <input type="hidden" name="store_id" value="{{ $store->id }}">
                        <button class="w-full py-2 px-3 rounded-xl bg-slate-100 hover:bg-rose-50 hover:text-rose-700 hover:border-rose-300 border border-slate-200 text-slate-700 text-xs font-semibold transition flex items-center justify-between gap-2">
                            <span class="flex items-center gap-2">
                                <i class="fa-solid fa-bullhorn text-slate-400 text-[11px]"></i>
                                {{ $store->name }}
                            </span>
                            <span class="text-[11px] {{ $stat['ads'] > 0 ? 'text-rose-600 font-bold' : 'text-slate-400' }}">
                                {{ Format::number($stat['ads']) }} baris
                            </span>
                        </button>
                    </form>
                @endforeach
                {{-- Hapus semua --}}
                <form action="{{ route('ads.clear') }}" method="POST"
                      onsubmit="return confirm('Reset SELURUH {{ Format::number($adCount) }} baris iklan? Tindakan ini tidak dapat dibatalkan.')">
                    @csrf
                    <button class="w-full py-2.5 px-4 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold transition flex items-center justify-between gap-2">
                        <span class="flex items-center gap-2">
                            <i class="fa-solid fa-rotate-left"></i> Reset Semua Iklan
                        </span>
                        <span class="text-[11px] text-rose-200">{{ Format::number($adCount) }} baris total</span>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                    <i class="fa-solid fa-file-export text-emerald-600"></i> Ekspor Data
                </h2>
                <p class="text-xs text-slate-500 mt-1">Unduh hasil perhitungan pesanan dalam format Excel.</p>
            </div>
            <a href="{{ route('orders.export') }}" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition flex items-center gap-2">
                <i class="fa-solid fa-download"></i> Download Hasil Excel (.xlsx)
            </a>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-indigo-200 p-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-flask"></i>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Muat Data Demo</h2>
                    <p class="text-xs text-slate-500 mt-1">Isi database dengan data contoh: HPP default, 12 baris pesanan (termasuk cancelled, missing HPP, multi-order), dan 4 data iklan sample.</p>
                    <p class="text-[11px] text-amber-600 mt-1.5"><i class="fa-solid fa-triangle-exclamation mr-1"></i>Semua data pesanan &amp; iklan yang ada sekarang akan dihapus.</p>
                </div>
            </div>
            <form action="{{ route('demo.load') }}" method="POST" onsubmit="return confirm('Muat data demo? Semua pesanan dan iklan yang ada sekarang akan dihapus.')">
                @csrf
                <button class="px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold transition flex items-center gap-2 shrink-0">
                    <i class="fa-solid fa-flask"></i> Muat Data Demo
                </button>
            </form>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-key"></i>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Ganti Password</h2>
                    <p class="text-xs text-slate-500 mt-1">Gunakan minimal 8 karakter dan jangan bagikan password Anda.</p>
                </div>
            </div>
            <div class="w-full sm:w-auto sm:min-w-[360px]">
                <form action="{{ route('settings.password') }}" method="POST" class="space-y-2.5">
                    @csrf
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Password saat ini</label>
                        <input type="password" name="current_password" required autocomplete="current-password"
                               class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs focus:outline-none focus:border-brand-500 bg-white">
                        @error('current_password')
                            <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Password baru</label>
                            <input type="password" name="password" required autocomplete="new-password"
                                   class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs focus:outline-none focus:border-brand-500 bg-white">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Ulangi password baru</label>
                            <input type="password" name="password_confirmation" required autocomplete="new-password"
                                   class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs focus:outline-none focus:border-brand-500 bg-white">
                        </div>
                    </div>
                    @error('password')
                        <p class="text-[11px] text-rose-600">{{ $message }}</p>
                    @enderror
                    <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-semibold transition flex items-center justify-center gap-2">
                        <i class="fa-solid fa-key"></i> Perbarui Password
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                    <i class="fa-solid fa-right-from-bracket text-rose-500"></i> Keluar
                </h2>
                <p class="text-xs text-slate-500 mt-1">Anda login sebagai <strong>{{ auth()->user()->name }}</strong> ({{ auth()->user()->email }}).</p>
            </div>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button class="px-4 py-2.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold transition flex items-center gap-2 border border-rose-200">
                    <i class="fa-solid fa-right-from-bracket"></i> Logout
                </button>
            </form>
        </div>
    </div>
@endsection
