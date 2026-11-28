@extends('layouts.app')

@section('title', 'Referensi Rumus Excel — BigSeller Processor')

@section('content')
<div class="space-y-6">
    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-5">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-brand-600">Transparansi Kalkulasi 100% Akurat</span>
            <h2 class="text-xl font-bold text-slate-900 mt-0.5">Referensi Rumus Kolom R s/d AB (Sesuai File Excel Anda)</h2>
            <p class="text-xs text-slate-500 mt-1">
                Seluruh perhitungan aplikasi ini mengikuti logika rumus pada file
                <code class="bg-slate-100 px-1.5 py-0.5 rounded">BigSeller_Oktober_Template_Dinamis_Tanpa_Proteksi_10000.xlsx</code>,
                dihitung di server Laravel dan disimpan pada tabel <code class="bg-slate-100 px-1.5 py-0.5 rounded">orders</code>.
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs border border-slate-200 rounded-xl overflow-hidden">
                <thead class="bg-slate-800 text-white uppercase text-[11px]">
                    <tr>
                        <th class="p-3 border-r border-slate-700">Kolom Excel</th>
                        <th class="p-3 border-r border-slate-700">Nama Field</th>
                        <th class="p-3 border-r border-slate-700">Rumus Asli di Template Excel</th>
                        <th class="p-3">Penjelasan Logika di Aplikasi Web</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    <tr class="bg-rose-50/40">
                        <td class="p-3 font-bold text-rose-700">Q (Filter Utama)</td>
                        <td class="p-3 font-semibold">Status Marketplace</td>
                        <td class="p-3 font-mono text-[11px]">LOWER(TRIM($Q2))="cancellation"</td>
                        <td class="p-3 text-slate-600">Jika status bernilai <strong>Cancellation</strong>, seluruh kolom R sampai AB otomatis bernilai kosong / Rp 0 agar tidak masuk hitungan omset.</td>
                    </tr>
                    <tr>
                        <td class="p-3 font-bold text-brand-700">Kolom R</td>
                        <td class="p-3 font-semibold">model1</td>
                        <td class="p-3 font-mono text-[11px]">ISNUMBER(SEARCH("hoodie", C2))...</td>
                        <td class="p-3 text-slate-600">Mencari kata kunci <strong>Hoodie, Sweater, Pendek, Panjang</strong> pada kolom <strong>C (Nama Produk)</strong>.</td>
                    </tr>
                    <tr>
                        <td class="p-3 font-bold text-brand-700">Kolom S</td>
                        <td class="p-3 font-semibold">model2</td>
                        <td class="p-3 font-mono text-[11px]">ISNUMBER(SEARCH("hoodie", D2))...</td>
                        <td class="p-3 text-slate-600">Mencari kata kunci pada kolom <strong>D (SKU)</strong>. Aturan kustom dari <strong>Pengaturan → Pembacaan Model dari SKU</strong> diprioritaskan lebih dulu, lalu kata kunci bawaan <strong>Hoodie, Sweater, Pendek, Panjang</strong>.</td>
                    </tr>
                    <tr>
                        <td class="p-3 font-bold text-brand-700">Kolom T</td>
                        <td class="p-3 font-semibold">fix model</td>
                        <td class="p-3 font-mono text-[11px]">IF(S2&lt;&gt;"", S2, R2)</td>
                        <td class="p-3 text-slate-600">Mengutamakan hasil deteksi dari SKU (<strong>model2</strong>). Jika SKU tidak mencantumkan model, otomatis mengambil dari Nama Produk (<strong>model1</strong>).</td>
                    </tr>
                    <tr>
                        <td class="p-3 font-bold text-brand-700">Kolom U</td>
                        <td class="p-3 font-semibold">size</td>
                        <td class="p-3 font-mono text-[11px]">SEARCH("6XL", E2) ... s/d "S"</td>
                        <td class="p-3 text-slate-600">Mengambil bagian <strong>paling belakang</strong> dari <strong>E (Nama Variasi)</strong> setelah tanda koma atau hubung, selama berupa ukuran utuh (<code>6XL, 5XL, 4XL, 3XL, 2XL, XL, L, M, S</code>). Alias beruntun dibaca otomatis: <code>XXL</code> → <code>2XL</code>, <code>XXXL</code> → <code>3XL</code>, <code>XXXXL</code> → <code>4XL</code>, <code>XXXXXL</code> → <code>5XL</code>, dan seterusnya.</td>
                    </tr>
                    <tr>
                        <td class="p-3 font-bold text-brand-700">Kolom V</td>
                        <td class="p-3 font-semibold">warna</td>
                        <td class="p-3 font-mono text-[11px]">TRIM(SUBSTITUTE(SUBSTITUTE(LOWER(E2), LOWER(U2), ""), ",", ""))</td>
                        <td class="p-3 text-slate-600">Menghapus teks ukuran, tanda koma, dan tanda hubung dari <strong>Nama Variasi</strong> sehingga menyisakan nama warna yang bersih.</td>
                    </tr>
                    <tr>
                        <td class="p-3 font-bold text-brand-700">Kolom W</td>
                        <td class="p-3 font-semibold">isi</td>
                        <td class="p-3 font-mono text-[11px]">IF(G2="","",VALUE(G2))</td>
                        <td class="p-3 text-slate-600">Mengambil nilai angka kuantitas barang dari kolom <strong>G (Jumlah)</strong>.</td>
                    </tr>
                    <tr>
                        <td class="p-3 font-bold text-brand-700">Kolom X</td>
                        <td class="p-3 font-semibold">dana kotor</td>
                        <td class="p-3 font-mono text-[11px]">IF(H2="","",VALUE(H2))</td>
                        <td class="p-3 text-slate-600">Mengambil nilai nominal dari kolom <strong>H (Subtotal Produk)</strong>.</td>
                    </tr>
                    <tr class="bg-amber-50/50">
                        <td class="p-3 font-bold text-amber-800">Kolom Y</td>
                        <td class="p-3 font-semibold">admin</td>
                        <td class="p-3 font-mono text-[11px]">(I2 / SUMIF($N$2:$N$10000, N2, $W$2:$W$10000)) * W2</td>
                        <td class="p-3 text-slate-600">Membagi <strong>Biaya Pengelolaan (I)</strong> dengan total seluruh jumlah (<strong>isi</strong>) pada <strong>Nomor Pesanan (N)</strong> yang sama, lalu dikalikan <strong>isi (W)</strong> baris tersebut. Opsional menambahkan biaya transaksi / voucher toko.</td>
                    </tr>
                    <tr>
                        <td class="p-3 font-bold text-brand-700">Kolom Z</td>
                        <td class="p-3 font-semibold">pelepasan dana</td>
                        <td class="p-3 font-mono text-[11px]">X2 - Y2</td>
                        <td class="p-3 text-slate-600"><strong>Dana Kotor (X)</strong> dikurangi potongan <strong>Admin (Y)</strong>.</td>
                    </tr>
                    <tr>
                        <td class="p-3 font-bold text-brand-700">Kolom AA</td>
                        <td class="p-3 font-semibold">HPP</td>
                        <td class="p-3 font-mono text-[11px]">INDEX(Database!$C:$C, MATCH(1, (A=T2)*(B=U2), 0)) * W2</td>
                        <td class="p-3 text-slate-600">Mencocokkan kombinasi <strong>Fix Model (T)</strong> dan <strong>Size (U)</strong> ke tabel Database HPP, lalu dikalikan <strong>Isi (W)</strong>.</td>
                    </tr>
                    <tr class="bg-emerald-50/50">
                        <td class="p-3 font-bold text-emerald-800">Kolom AB</td>
                        <td class="p-3 font-semibold">omset</td>
                        <td class="p-3 font-mono text-[11px]">Z2 - AA2</td>
                        <td class="p-3 text-slate-600"><strong>Pelepasan Dana (Z)</strong> dikurangi <strong>HPP (AA)</strong> menghasilkan laba/omset bersih per baris pesanan.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
