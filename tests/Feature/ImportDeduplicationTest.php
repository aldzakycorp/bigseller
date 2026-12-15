<?php

namespace Tests\Feature;

use App\Models\AdRecord;
use App\Models\Order;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ImportDeduplicationTest extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        return User::factory()->create();
    }

    private function makeCsvUpload(string $filename, array $rows): UploadedFile
    {
        $handle = fopen('php://temp', 'r+');
        foreach ($rows as $row) {
            fputcsv($handle, $row);
        }
        rewind($handle);
        $content = stream_get_contents($handle) ?: '';
        fclose($handle);

        return UploadedFile::fake()->createWithContent($filename, $content);
    }

    public function test_order_import_deduplicates_within_file_and_overwrites_old_data(): void
    {
        $user = $this->user();
        $store = Store::query()->withoutGlobalScope('user')->where('user_id', $user->id)->where('name', 'Collection')->firstOrFail();

        // Simulasikan sudah ada 2 baris duplikat lama di database untuk pesanan yang sama.
        Order::query()->create([
            'user_id' => $user->id,
            'store_id' => $store->id,
            'waktu_pesanan' => '2024-10-10 08:00:00',
            'nama_toko' => 'Collection',
            'nama_produk' => 'Hoodie Lama',
            'sku' => 'HD-HITAM-L',
            'nama_variasi' => 'Hitam, L',
            'harga_satuan' => 100000,
            'jumlah' => 1,
            'subtotal_produk' => 100000,
            'biaya_pengelolaan' => 5000,
            'nomor_pesanan' => 'ORD-DUP-001',
            'status_marketplace' => 'Shipping',
        ]);
        Order::query()->create([
            'user_id' => $user->id,
            'store_id' => $store->id,
            'waktu_pesanan' => '2024-10-10 08:00:00',
            'nama_toko' => 'Collection',
            'nama_produk' => 'Hoodie Lama 2',
            'sku' => 'hd-hitam-l',
            'nama_variasi' => 'Hitam,  L',
            'harga_satuan' => 100000,
            'jumlah' => 1,
            'subtotal_produk' => 100000,
            'biaya_pengelolaan' => 6000,
            'nomor_pesanan' => 'ORD-DUP-001',
            'status_marketplace' => 'Shipping',
        ]);

        $header = [
            'Waktu Pesanan Dibuat', 'Nama Panggilan Toko BigSeller', 'Nama Produk', 'SKU', 'Nama Variasi',
            'Harga Satuan', 'Jumlah', 'Subtotal Produk', 'Biaya Pengelolaan', 'Biaya Transaksi',
            'Voucher Toko', 'Voucher', 'Metode Pembayaran', 'Nomor Pesanan', 'Nomor Resi',
            'Waktu Dikirim', 'Status Marketplace',
        ];

        // File baru berisi 2 baris untuk pesanan yang sama (baris kedua lebih baru) + 1 pesanan baru.
        $file = $this->makeCsvUpload('orders.csv', [
            $header,
            [
                '2024-10-10 08:00:00', 'Collection', 'Hoodie Versi 1', 'HD-HITAM-L', 'Hitam, L',
                120000, 1, 120000, 8000, 0, 0, 0, 'COD', 'ORD-DUP-001', 'RESI-1', '2024-10-10 12:00:00', 'Shipping',
            ],
            [
                '2024-10-10 08:00:00', 'Collection', 'Hoodie Versi Baru', 'HD-HITAM-L', 'Hitam, L',
                135000, 1, 135000, 10800, 0, 0, 0, 'COD', 'ORD-DUP-001', 'RESI-1', '2024-10-10 12:00:00', 'Completed',
            ],
            [
                '2024-10-11 09:00:00', 'Collection', 'Sweater Polos', 'SW-NAVY-XL', 'Navy, XL',
                110000, 1, 110000, 8800, 0, 0, 0, 'COD', 'ORD-NEW-002', 'RESI-2', '2024-10-11 15:00:00', 'Completed',
            ],
        ]);

        $this->actingAs($user)
            ->post(route('orders.import'), ['order_file' => $file])
            ->assertRedirect()
            ->assertSessionHas('success');

        $orders = Order::query()->withoutGlobalScope('user')->where('user_id', $user->id)->orderBy('nomor_pesanan')->get();

        $this->assertCount(2, $orders);

        $updated = $orders->firstWhere('nomor_pesanan', 'ORD-DUP-001');
        $this->assertNotNull($updated);
        $this->assertSame('Hoodie Versi Baru', $updated->nama_produk);
        $this->assertSame(135000.0, (float) $updated->subtotal_produk);
        $this->assertSame(10800.0, (float) $updated->biaya_pengelolaan);
        $this->assertSame('Completed', $updated->status_marketplace);
    }

    public function test_ads_import_deduplicates_and_overwrites_old_records_across_date_formats(): void
    {
        $user = $this->user();
        $store = Store::query()->withoutGlobalScope('user')->where('user_id', $user->id)->where('name', 'Collection')->firstOrFail();

        // Simulasikan data iklan lama yang duplikat & format tanggal berbeda (DD/MM/YYYY vs YYYY-MM-DD).
        AdRecord::query()->create([
            'user_id' => $user->id,
            'store_id' => $store->id,
            'store' => 'Collection',
            'source_file' => 'old1.csv',
            'date' => '10/10/2024',
            'campaign_name' => 'Iklan Hoodie',
            'views' => 100,
            'clicks' => 10,
            'sold' => 1,
            'gmv' => 135000,
            'cost' => 15000,
        ]);
        AdRecord::query()->create([
            'user_id' => $user->id,
            'store_id' => $store->id,
            'store' => 'Collection',
            'source_file' => 'old2.csv',
            'date' => '2024-10-10',
            'campaign_name' => 'iklan hoodie',
            'views' => 120,
            'clicks' => 12,
            'sold' => 1,
            'gmv' => 135000,
            'cost' => 18000,
        ]);

        // File baru berisi duplikat di dalam file (baris kedua harus menimpa baris pertama, bukan dijumlahkan).
        $file = $this->makeCsvUpload('collection_ads.csv', [
            ['Tanggal', 'Nama Iklan', 'Dilihat', 'Klik', 'Terjual', 'Omzet', 'Biaya'],
            ['2024-10-10', 'Iklan Hoodie', 150, 15, 2, 270000, 20000],
            ['2024-10-10', 'Iklan Hoodie', 200, 25, 3, 405000, 25000],
            ['2024-10-11', 'Iklan Sweater', 90, 9, 1, 120000, 12000],
        ]);

        $this->actingAs($user)
            ->post(route('ads.import'), [
                'ads_file' => $file,
                'store' => (string) $store->id,
            ])
            ->assertRedirect(route('ads.index'))
            ->assertSessionHas('success');

        $ads = AdRecord::query()->withoutGlobalScope('user')->where('user_id', $user->id)->orderBy('date')->get();

        $this->assertCount(2, $ads);

        $hoodieAd = $ads->firstWhere('date', '2024-10-10');
        $this->assertNotNull($hoodieAd);
        $this->assertSame(25000.0, (float) $hoodieAd->cost);
        $this->assertSame(200, (int) $hoodieAd->views);
        $this->assertSame('collection_ads.csv', $hoodieAd->source_file);
    }

    public function test_manual_ad_entry_overwrites_existing_same_day_campaign_without_duplicate(): void
    {
        $user = $this->user();
        $store = Store::query()->withoutGlobalScope('user')->where('user_id', $user->id)->where('name', 'Collection')->firstOrFail();

        $this->actingAs($user)->post(route('ads.store'), [
            'store' => (string) $store->id,
            'campaign_name' => 'Iklan Harian',
            'cost' => 50000,
        ])->assertRedirect();

        $this->actingAs($user)->post(route('ads.store'), [
            'store' => (string) $store->id,
            'campaign_name' => 'iklan harian',
            'cost' => 75000,
        ])->assertRedirect();

        $ads = AdRecord::query()->withoutGlobalScope('user')->where('user_id', $user->id)->get();

        $this->assertCount(1, $ads);
        $this->assertSame(75000.0, (float) $ads->first()->cost);
    }

    public function test_unmatched_null_store_orders_and_ads_do_not_leak_into_other_store_filters(): void
    {
        $user = $this->user();
        $collection = Store::query()->withoutGlobalScope('user')->where('user_id', $user->id)->where('name', 'Collection')->firstOrFail();

        Order::query()->create([
            'user_id' => $user->id,
            'store_id' => $collection->id,
            'waktu_pesanan' => '2024-10-10 08:00:00',
            'nama_toko' => 'Collection',
            'nama_produk' => 'Hoodie Collection',
            'sku' => 'HD-L',
            'nama_variasi' => 'Hitam, L',
            'harga_satuan' => 100000,
            'jumlah' => 1,
            'subtotal_produk' => 100000,
            'biaya_pengelolaan' => 5000,
            'nomor_pesanan' => 'ORD-COLL-1',
            'status_marketplace' => 'Completed',
        ]);

        Order::query()->create([
            'user_id' => $user->id,
            'store_id' => null,
            'waktu_pesanan' => '2024-10-10 09:00:00',
            'nama_toko' => 'ALPHAOFFICIAL',
            'nama_produk' => 'Hoodie Alpha',
            'sku' => 'HD-XL',
            'nama_variasi' => 'Putih, XL',
            'harga_satuan' => 120000,
            'jumlah' => 1,
            'subtotal_produk' => 120000,
            'biaya_pengelolaan' => 6000,
            'nomor_pesanan' => 'ORD-ALPHA-1',
            'status_marketplace' => 'Completed',
        ]);

        AdRecord::query()->create([
            'user_id' => $user->id,
            'store_id' => null,
            'store' => 'ALPHAOFFICIAL',
            'source_file' => 'alpha.csv',
            'date' => '2024-10-10',
            'campaign_name' => 'Iklan Alpha',
            'cost' => 30000,
        ]);

        $this->actingAs($user)
            ->get(route('dashboard', ['store' => $collection->slug]))
            ->assertOk()
            ->assertSee('ORD-COLL-1')
            ->assertDontSee('ORD-ALPHA-1');

        $this->actingAs($user)
            ->get(route('stores.show.order', ['store' => $collection->slug]))
            ->assertOk()
            ->assertSee('ORD-COLL-1')
            ->assertDontSee('ORD-ALPHA-1');

        $this->actingAs($user)
            ->get(route('ads.index', ['store' => $collection->slug]))
            ->assertOk()
            ->assertDontSee('ALPHAOFFICIAL');
    }

    public function test_admin_fee_allocates_biaya_pengelolaan_proportionally_by_total_order_qty(): void
    {
        $user = $this->user();
        $store = Store::query()->withoutGlobalScope('user')->where('user_id', $user->id)->where('name', 'Collection')->firstOrFail();

        // 1 baris dengan jumlah = 2: admin = (24800 / 2) * 2 = 24800.
        Order::query()->create([
            'user_id' => $user->id,
            'store_id' => $store->id,
            'waktu_pesanan' => '2024-10-10 08:00:00',
            'nama_toko' => 'Collection',
            'nama_produk' => 'Hoodie',
            'sku' => 'HD-L',
            'nama_variasi' => 'Hitam, L',
            'harga_satuan' => 155000,
            'jumlah' => 2,
            'subtotal_produk' => 310000,
            'biaya_pengelolaan' => 24800,
            'nomor_pesanan' => 'ORD-SINGLE-QTY2',
            'status_marketplace' => 'Completed',
        ]);

        // 2 baris dengan nomor pesanan sama (total isi = 1 + 2 = 3):
        // baris isi 1 => (18000 / 3) * 1 = 6000, baris isi 2 => (18000 / 3) * 2 = 12000 (total 18000).
        Order::query()->create([
            'user_id' => $user->id,
            'store_id' => $store->id,
            'waktu_pesanan' => '2024-10-10 09:00:00',
            'nama_toko' => 'Collection',
            'nama_produk' => 'Sweater',
            'sku' => 'SW-XL',
            'nama_variasi' => 'Maroon, XL',
            'harga_satuan' => 120000,
            'jumlah' => 1,
            'subtotal_produk' => 120000,
            'biaya_pengelolaan' => 18000,
            'nomor_pesanan' => 'ORD-MULTI-2ROWS',
            'status_marketplace' => 'Completed',
        ]);
        Order::query()->create([
            'user_id' => $user->id,
            'store_id' => $store->id,
            'waktu_pesanan' => '2024-10-10 09:00:00',
            'nama_toko' => 'Collection',
            'nama_produk' => 'Pendek',
            'sku' => 'PD-L',
            'nama_variasi' => 'Putih, L',
            'harga_satuan' => 75000,
            'jumlah' => 2,
            'subtotal_produk' => 150000,
            'biaya_pengelolaan' => 18000,
            'nomor_pesanan' => 'ORD-MULTI-2ROWS',
            'status_marketplace' => 'Completed',
        ]);

        app(\App\Services\OrderCalculator::class)->recalculate($user->id);

        $single = Order::query()->withoutGlobalScope('user')->where('nomor_pesanan', 'ORD-SINGLE-QTY2')->firstOrFail();
        $this->assertSame(24800.0, (float) $single->admin);
        $this->assertSame(285200.0, (float) $single->pelepasan_dana);

        $multi = Order::query()->withoutGlobalScope('user')->where('nomor_pesanan', 'ORD-MULTI-2ROWS')->orderBy('jumlah')->get();
        $this->assertCount(2, $multi);
        $this->assertSame(6000.0, (float) $multi[0]->admin);
        $this->assertSame(12000.0, (float) $multi[1]->admin);
        $this->assertSame(18000.0, (float) $multi->sum('admin'));
    }

    public function test_unregistered_store_orders_are_skipped_on_import_and_lainnya_is_hidden(): void
    {
        $user = $this->user();

        $header = [
            'Waktu Pesanan Dibuat', 'Nama Panggilan Toko BigSeller', 'Nama Produk', 'SKU', 'Nama Variasi',
            'Harga Satuan', 'Jumlah', 'Subtotal Produk', 'Biaya Pengelolaan', 'Biaya Transaksi',
            'Voucher Toko', 'Voucher', 'Metode Pembayaran', 'Nomor Pesanan', 'Nomor Resi',
            'Waktu Dikirim', 'Status Marketplace',
        ];

        $file = $this->makeCsvUpload('mixed_stores.csv', [
            $header,
            [
                '2024-10-10 08:00:00', 'Collection', 'Hoodie Terdaftar', 'HD-L', 'Hitam, L',
                100000, 1, 100000, 5000, 0, 0, 0, 'COD', 'ORD-REG-1', 'RESI-1', '2024-10-10 12:00:00', 'Completed',
            ],
            [
                '2024-10-10 09:00:00', 'ALPHAOFFICIAL', 'Hoodie Tidak Terdaftar', 'HD-XL', 'Putih, XL',
                120000, 1, 120000, 6000, 0, 0, 0, 'COD', 'ORD-UNREG-1', 'RESI-2', '2024-10-10 12:00:00', 'Completed',
            ],
        ]);

        $this->actingAs($user)
            ->post(route('orders.import'), ['order_file' => $file])
            ->assertRedirect()
            ->assertSessionHas('success');

        $orders = Order::query()->withoutGlobalScope('user')->where('user_id', $user->id)->get();
        $this->assertCount(1, $orders);
        $this->assertSame('ORD-REG-1', $orders->first()->nomor_pesanan);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('ORD-REG-1')
            ->assertDontSee('ALPHAOFFICIAL')
            ->assertDontSee('Lainnya');

        $this->actingAs($user)
            ->get(route('bigseller.index'))
            ->assertOk()
            ->assertDontSee('Lainnya');
    }

    public function test_raw_101_column_bigseller_export_maps_all_fields_accurately(): void
    {
        $user = $this->user();

        $headers = [
            'Nomor Pesanan', 'Nomor Paket', 'Jenis Pesanan', 'Penandaan Pesanan', 'Jenis Paket',
            'Nomor Paket Utama', 'Nomor Invoice', 'Status Pesanan', 'Status Marketplace', 'Marketplace',
            'Toko Marketplace', "Nama Panggilan Toko   \nBigSeller", 'Nama Penjual', 'Nama Pembeli',
            'Nomor Pelanggan', 'Nama Pelanggan', 'Nama Penerima', 'Nomor Telepon', 'Kode Pos', 'Negara',
            'Provinsi', 'Kabupaten/Kota', 'Kecamatan', 'Kelurahan', 'Alamat Lengkap', 'SKU', 'Product ID',
            'Nama Produk', 'Nama Variasi', 'Kategori Tingkat Pertama', 'Kategori Tingkat Kedua',
            'Kategori Tingkat Ketiga', 'Jumlah', 'Harga Satuan', 'Subtotal Produk', 'Harga Awal Produk',
            'SKU Gudang', 'Nama SKU Gudang', 'Satuan Dasar', 'Nomor Seri', 'Tautan Gambar',
            'Dialokasikan/Kurangi', 'Modal SKU Gudang', 'Harga Referensi', 'Berat Produk', 'Panjang',
            'Lebar', 'Tinggi', 'Nomor Rak', 'Berat Paket(g)', 'Pemeriksa Paket', 'Staf penjualan',
            'Sudah Melakukan Pengurangan Stok', 'Jenis Pemenuhan Pesanan', 'Sudah Melakukan Penambahan Stok',
            'Gudang Asal', 'Jasa Kirim yang Dipilih Pembeli', 'Nama Jasa Kirim', 'Metode Pengiriman',
            'Nomor Resi', 'Ongkos Kirim', 'Ongkos kirim yang dibayar oleh penjual',
            'Diskon Ongkos Kirim Penjual', 'Diskon Ongkos Kirim Marketplace', 'Total Pesanan',
            'Metode Pembayaran', 'Biaya Pengelolaan', 'Biaya Transaksi', 'Diskon Penjual',
            'Diskon Marketplace', 'Voucher', 'Voucher Toko', 'Mata Uang', 'Waktu Pesanan Dibuat',
            'Waktu Pesanan Dibayar', 'Waktu Berlaku', 'Waktu Kedaluwarsa', 'Waktu Proses', 'Waktu Cetak',
            'Waktu Pesanan Dikirim', 'Waktu Dikirim', 'Waktu Selesai', 'Waktu Pembatalan',
            'Alasan Pembatalan', 'Status Sebelum Dibatakan', 'Pesan dari Pembeli', 'Catatan Penjual',
            'Catatan untuk Customer Service', 'Catatan untuk Pengambilan Barang', 'Saluran Pembayaran',
            'PPN', 'Biaya Layanan', 'Yang Membatalkan', 'Nomor Pesanan Marketplace',
            'Status Pembayaran Periode', 'Dana yang Sudah Dibayar', 'Dana yang Belum Dibayar',
            'Tanggal Dana Masuk', 'Nama Pemasok', 'Kode Pemasok', 'Pesanan Tidak Normal',
        ];

        $this->assertCount(101, $headers);

        $row = array_fill(0, 101, '');
        $row[0] = '261202RAW001';                 // Nomor Pesanan
        $row[7] = 'Selesai';                      // Status Pesanan
        $row[8] = 'Completed';                    // Status Marketplace
        $row[10] = 'TokoLainSalah';               // Toko Marketplace (harus tidak dipakai)
        $row[11] = 'Collection';                  // Nama Panggilan Toko BigSeller
        $row[25] = 'HD-HITAM-XL';                 // SKU
        $row[27] = 'Jaket Hoodie Tebal';          // Nama Produk
        $row[28] = 'Hitam, XL';                   // Nama Variasi
        $row[32] = 2;                             // Jumlah
        $row[33] = 135000;                        // Harga Satuan
        $row[34] = 270000;                        // Subtotal Produk
        $row[36] = 'SKU-GUDANG-SALAH';            // SKU Gudang (harus tidak dipakai)
        $row[59] = 'SPX101COL';                   // Nomor Resi
        $row[65] = 'COD';                         // Metode Pembayaran
        $row[66] = 21600;                         // Biaya Pengelolaan
        $row[67] = 3500;                          // Biaya Transaksi
        $row[70] = 5000;                          // Voucher
        $row[71] = 2500;                          // Voucher Toko
        $row[73] = '2026-12-01 10:30:00';         // Waktu Pesanan Dibuat
        $row[79] = '2026-12-01 14:00:00';         // Waktu Pesanan Dikirim
        $row[80] = '2026-12-01 16:45:00';         // Waktu Dikirim
        $row[91] = 99999;                         // Biaya Layanan (harus tidak dipakai sbg biaya_pengelolaan)
        $row[93] = 'MKT-ORDER-999';               // Nomor Pesanan Marketplace

        $file = $this->makeCsvUpload('bigseller_101_cols.csv', [$headers, $row]);

        $this->actingAs($user)
            ->post(route('orders.import'), ['order_file' => $file])
            ->assertRedirect()
            ->assertSessionHas('success');

        $order = Order::query()->withoutGlobalScope('user')->where('user_id', $user->id)->first();

        $this->assertNotNull($order);
        $this->assertSame('261202RAW001', $order->nomor_pesanan);
        $this->assertSame('Collection', $order->nama_toko);
        $this->assertSame('Jaket Hoodie Tebal', $order->nama_produk);
        $this->assertSame('HD-HITAM-XL', $order->sku);
        $this->assertSame('Hitam, XL', $order->nama_variasi);
        $this->assertSame(135000.0, (float) $order->harga_satuan);
        $this->assertSame(2.0, (float) $order->jumlah);
        $this->assertSame(270000.0, (float) $order->subtotal_produk);
        $this->assertSame(21600.0, (float) $order->biaya_pengelolaan);
        $this->assertSame(3500.0, (float) $order->biaya_transaksi);
        $this->assertSame(2500.0, (float) $order->voucher_toko);
        $this->assertSame(5000.0, (float) $order->voucher);
        $this->assertSame('COD', $order->metode_pembayaran);
        $this->assertSame('SPX101COL', $order->nomor_resi);
        $this->assertSame('2026-12-01 10:30:00', $order->waktu_pesanan);
        $this->assertSame('2026-12-01 16:45:00', $order->waktu_dikirim);
        $this->assertSame('Completed', $order->status_marketplace);
    }

    public function test_saldo_cair_tab_shows_only_completed_orders_for_store(): void
    {
        $user = $this->user();
        $collection = Store::query()->withoutGlobalScope('user')->where('user_id', $user->id)->where('name', 'Collection')->firstOrFail();

        Order::query()->create([
            'user_id' => $user->id,
            'store_id' => $collection->id,
            'waktu_pesanan' => '2026-12-01 10:00:00',
            'nama_toko' => 'Collection',
            'nama_produk' => 'Hoodie Cair',
            'sku' => 'HD-L',
            'nama_variasi' => 'Hitam, L',
            'harga_satuan' => 150000,
            'jumlah' => 1,
            'subtotal_produk' => 150000,
            'biaya_pengelolaan' => 10000,
            'nomor_pesanan' => 'ORD-CAIR-001',
            'status_marketplace' => 'Completed',
            'isi' => 1,
            'dana_kotor' => 150000,
            'admin' => 10000,
            'pelepasan_dana' => 140000,
            'hpp' => 80000,
            'omset' => 60000,
            'missing_hpp' => false,
            'is_cancelled' => false,
        ]);

        AdRecord::query()->create([
            'user_id' => $user->id,
            'store_id' => $collection->id,
            'store' => 'Collection',
            'source_file' => 'coll.csv',
            'date' => '2026-12-01',
            'campaign_name' => 'Iklan Cair',
            'cost' => 20000,
        ]);

        Order::query()->create([
            'user_id' => $user->id,
            'store_id' => $collection->id,
            'waktu_pesanan' => '2026-12-01 11:00:00',
            'nama_toko' => 'Collection',
            'nama_produk' => 'Hoodie Belum Cair',
            'sku' => 'HD-XL',
            'nama_variasi' => 'Navy, XL',
            'harga_satuan' => 160000,
            'jumlah' => 1,
            'subtotal_produk' => 160000,
            'biaya_pengelolaan' => 10000,
            'nomor_pesanan' => 'ORD-SHIP-002',
            'status_marketplace' => 'Shipping',
            'isi' => 1,
            'dana_kotor' => 160000,
            'admin' => 10000,
            'pelepasan_dana' => 150000,
            'is_cancelled' => false,
        ]);

        $this->actingAs($user)
            ->get(route('stores.show.order', ['store' => $collection->slug]))
            ->assertOk()
            ->assertSee('Saldo Cair');

        // 2 pesanan aktif (1 Completed qty 1 + 1 Shipping qty 1), iklan harian 20.000 => porsi iklan pesanan cair = 10.000.
        // Net Profit pesanan cair saja = Omset (60.000) - Porsi Iklan (10.000) = 50.000.
        $this->actingAs($user)
            ->get(route('stores.show.saldo_cair', ['store' => $collection->slug]))
            ->assertOk()
            ->assertSee('Saldo Cair Toko Collection')
            ->assertSee('Net Profit')
            ->assertSee('50.000')
            ->assertSee('ORD-CAIR-001')
            ->assertDontSee('ORD-SHIP-002');

        $this->actingAs($user)
            ->get(route('stores.all.saldo_cair'))
            ->assertOk()
            ->assertSee('Saldo Cair Semua Toko')
            ->assertSee('ORD-CAIR-001')
            ->assertDontSee('ORD-SHIP-002');
    }
}
