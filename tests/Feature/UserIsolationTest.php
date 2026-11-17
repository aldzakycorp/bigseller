<?php

namespace Tests\Feature;

use App\Models\HppEntry;
use App\Models\Order;
use App\Models\Setting;
use App\Models\Store;
use App\Models\User;
use App\Services\OrderCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_data_is_scoped_to_the_authenticated_user(): void
    {
        $first = User::create([
            'name' => 'First',
            'email' => 'first@example.com',
            'password' => 'password',
        ]);

        $second = User::create([
            'name' => 'Second',
            'email' => 'second@example.com',
            'password' => 'password',
        ]);

        $this->assertSame(3, Store::withoutGlobalScope('user')->where('user_id', $first->id)->count());
        $this->assertSame(3, Store::withoutGlobalScope('user')->where('user_id', $second->id)->count());

        $this->insertOrder($first, 'FIRST-ORDER', 100000, 10000);
        $this->insertOrder($second, 'SECOND-ORDER', 200000, 20000);

        $this->insertHpp($first, 'Hoodie', 'L', 80000);
        $this->insertHpp($second, 'Hoodie', 'L', 50000);

        Setting::putFor($first->id, 'include_trx_fee', false);

        $this->actingAs($first);

        $this->assertSame(1, Order::query()->count());
        $this->assertSame('FIRST-ORDER', Order::query()->first()->nomor_pesanan);
        $this->assertSame(1, HppEntry::query()->count());
        $this->assertSame(80000.0, HppEntry::query()->first()->hpp);

        app(OrderCalculator::class)->recalculate();

        $firstOrder = Order::query()->first();
        $this->assertSame(80000.0, $firstOrder->hpp);
        $this->assertSame(10000.0, $firstOrder->omset);

        $secondOrder = Order::withoutGlobalScope('user')->where('user_id', $second->id)->first();
        $this->assertNull($secondOrder->hpp);

        $this->actingAs($second);

        $this->assertSame(1, Order::query()->count());
        $this->assertSame('SECOND-ORDER', Order::query()->first()->nomor_pesanan);

        app(OrderCalculator::class)->recalculate();

        $secondOrder = Order::query()->first();
        $this->assertSame(50000.0, $secondOrder->hpp);
        $this->assertSame(130000.0, $secondOrder->omset);
    }

    private function insertOrder(User $user, string $number, float $subtotal, float $fee): void
    {
        Order::query()->withoutGlobalScope('user')->insert([
            'user_id' => $user->id,
            'store_id' => Store::resolveId($user->id, 'Collection'),
            'waktu_pesanan' => '2024-10-01 08:00:00',
            'nama_toko' => 'Collection',
            'nama_produk' => 'Hoodie Premium',
            'sku' => 'HD-L',
            'nama_variasi' => 'Hitam, L',
            'harga_satuan' => $subtotal,
            'jumlah' => 1,
            'subtotal_produk' => $subtotal,
            'biaya_pengelolaan' => $fee,
            'biaya_transaksi' => 0,
            'voucher_toko' => 0,
            'voucher' => 0,
            'metode_pembayaran' => 'COD',
            'nomor_pesanan' => $number,
            'nomor_resi' => null,
            'waktu_dikirim' => null,
            'status_marketplace' => 'Completed',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function insertHpp(User $user, string $model, string $size, float $hpp): void
    {
        HppEntry::query()->insert([
            'user_id' => $user->id,
            'model' => $model,
            'size' => $size,
            'hpp' => $hpp,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
