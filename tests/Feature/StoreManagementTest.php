<?php

namespace Tests\Feature;

use App\Models\AdRecord;
use App\Models\Order;
use App\Models\Store;
use App\Models\User;
use App\Services\DashboardStats;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_a_store_with_bigseller_and_ads_names(): void
    {
        $user = $this->user();

        $response = $this->actingAs($user)->post(route('settings.stores.store'), [
            'name' => 'Sepatu',
            'bigseller_name' => 'Sepatu BigSeller',
            'ads_name' => 'sepatu.ads',
        ]);

        $response->assertRedirect();

        $store = Store::query()->where('name', 'Sepatu')->first();

        $this->assertNotNull($store);
        $this->assertSame('sepatu', $store->slug);
        $this->assertSame('Sepatu BigSeller', $store->bigseller_name);
        $this->assertSame('sepatu.ads', $store->ads_name);
        $this->assertSame(4, $store->sort_order);

        $this->actingAs($user)
            ->get(route('settings.index'))
            ->assertOk()
            ->assertSee('Sepatu')
            ->assertSee('sepatu.ads');

        $this->actingAs($user)
            ->get(route('stores.show.order', ['store' => 'sepatu']))
            ->assertOk();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Sepatu');
    }

    public function test_renaming_a_store_updates_sidebar_and_existing_ad_rows(): void
    {
        $user = $this->user();
        $store = Store::query()->where('name', 'Collection')->firstOrFail();

        $ad = AdRecord::query()->create([
            'user_id' => $user->id,
            'store_id' => $store->id,
            'store' => 'Collection',
            'source_file' => 'coll.csv',
            'date' => '2024-10-01',
            'campaign_name' => 'Iklan Lama',
            'views' => 0,
            'clicks' => 0,
            'sold' => 0,
            'gmv' => 0,
            'cost' => 10000,
        ]);

        $response = $this->actingAs($user)->patch(route('settings.stores.update', $store), [
            'name' => 'Koleksi',
            'bigseller_name' => 'Koleksi BigSeller',
            'ads_name' => 'al_dzaky',
        ]);

        $response->assertRedirect();

        $store->refresh();

        $this->assertSame('Koleksi', $store->name);
        $this->assertSame('collection', $store->slug);
        $this->assertSame('Koleksi', $ad->fresh()->store);

        $this->actingAs($user)
            ->get(route('settings.index'))
            ->assertOk()
            ->assertSee('Koleksi');
    }

    public function test_deleting_a_store_removes_its_orders_and_ads_but_keeps_the_last_store(): void
    {
        $user = $this->user();
        $collection = Store::query()->where('name', 'Collection')->firstOrFail();
        $clothes = Store::query()->where('name', 'Clothes')->firstOrFail();
        $hh = Store::query()->where('name', 'H&H')->firstOrFail();

        $this->insertOrder($user, $collection, 'INV-DELETE');
        AdRecord::query()->create([
            'user_id' => $user->id,
            'store_id' => $collection->id,
            'store' => 'Collection',
            'source_file' => 'coll.csv',
            'date' => '2024-10-01',
            'campaign_name' => 'Iklan Hapus',
            'views' => 0,
            'clicks' => 0,
            'sold' => 0,
            'gmv' => 0,
            'cost' => 5000,
        ]);

        $this->actingAs($user)
            ->delete(route('settings.stores.destroy', $collection))
            ->assertRedirect();

        $this->assertDatabaseMissing('stores', ['id' => $collection->id]);
        $this->assertDatabaseMissing('orders', ['store_id' => $collection->id]);
        $this->assertDatabaseMissing('ad_records', ['store_id' => $collection->id]);

        $this->actingAs($user)->delete(route('settings.stores.destroy', $clothes))->assertRedirect();
        $this->actingAs($user)
            ->delete(route('settings.stores.destroy', $hh))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('stores', ['id' => $hh->id]);
    }

    public function test_dynamic_store_page_shows_only_its_own_orders(): void
    {
        $user = $this->user();
        $collection = Store::query()->where('name', 'Collection')->firstOrFail();
        $clothes = Store::query()->where('name', 'Clothes')->firstOrFail();

        $this->insertOrder($user, $collection, 'INV-COLLECTION');
        $this->insertOrder($user, $clothes, 'INV-CLOTHES');

        $this->actingAs($user)
            ->get(route('stores.show.order', ['store' => 'collection']))
            ->assertOk()
            ->assertSee('INV-COLLECTION')
            ->assertDontSee('INV-CLOTHES')
            ->assertSee('/toko/collection/iklan');

        $this->actingAs($user)
            ->get(route('stores.show.iklan', ['store' => 'collection']))
            ->assertOk();
    }

    public function test_dashboard_month_tabs_support_human_readable_order_dates(): void
    {
        $user = $this->user();
        $collection = Store::query()->where('name', 'Collection')->firstOrFail();

        $this->insertOrder($user, $collection, 'INV-HUMAN-DATE', '14 Nov 2026 14:26');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Nov 2026')
            ->assertSee('INV-HUMAN-DATE');

        $this->actingAs($user)
            ->get(route('dashboard', ['month' => '2026-11']))
            ->assertOk()
            ->assertSee('INV-HUMAN-DATE');

        $this->actingAs($user)
            ->get(route('dashboard', ['month' => '2026-10']))
            ->assertOk()
            ->assertDontSee('INV-HUMAN-DATE');
    }

    public function test_month_comparison_uses_the_same_day_cutoff_as_previous_month(): void
    {
        $this->travelTo('2026-11-14 12:00:00');

        $user = $this->user();
        $collection = Store::query()->where('name', 'Collection')->firstOrFail();

        $this->insertOrder($user, $collection, 'INV-CURRENT', '14 Nov 2026 10:00');
        $this->insertOrder($user, $collection, 'INV-PREVIOUS-IN', '10 Oct 2026 10:00');
        $this->insertOrder($user, $collection, 'INV-PREVIOUS-OUT', '20 Oct 2026 10:00');

        $amounts = [
            'INV-CURRENT' => 150000,
            'INV-PREVIOUS-IN' => 100000,
            'INV-PREVIOUS-OUT' => 500000,
        ];

        foreach ($amounts as $number => $amount) {
            Order::query()->withoutGlobalScope('user')
                ->where('nomor_pesanan', $number)
                ->update(['dana_kotor' => $amount]);
        }

        $comparison = app(DashboardStats::class)->compareMonth($collection, '2026-11');

        $this->assertNotNull($comparison);
        $this->assertSame(150000.0, $comparison['current']['gross']);
        $this->assertSame(100000.0, $comparison['previous']['gross']);
        $this->assertSame(50.0, $comparison['metrics']['gross']['delta']);

        $this->actingAs($user)
            ->get(route('dashboard', ['month' => '2026-11']))
            ->assertOk()
            ->assertSee('vs bln lalu');
    }

    private function user(): User
    {
        return User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);
    }

    private function insertOrder(User $user, Store $store, string $number, string $date = '2024-10-01 08:00:00'): void
    {
        Order::query()->withoutGlobalScope('user')->insert([
            'user_id' => $user->id,
            'store_id' => $store->id,
            'waktu_pesanan' => $date,
            'nama_toko' => $store->bigseller_name ?: $store->name,
            'nama_produk' => 'Hoodie Premium',
            'sku' => 'HD-L',
            'nama_variasi' => 'Hitam, L',
            'harga_satuan' => 100000,
            'jumlah' => 1,
            'subtotal_produk' => 100000,
            'biaya_pengelolaan' => 10000,
            'biaya_transaksi' => 0,
            'voucher_toko' => 0,
            'voucher' => 0,
            'metode_pembayaran' => 'COD',
            'nomor_pesanan' => $number,
            'nomor_resi' => null,
            'waktu_dikirim' => null,
            'status_marketplace' => 'Completed',
            'is_cancelled' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
