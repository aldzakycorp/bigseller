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
}
