<?php

namespace Tests\Feature;

use App\Models\HppEntry;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SizeDetectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_size_is_taken_from_the_tail_of_the_variation_and_aliases_are_normalized(): void
    {
        $calculator = app(OrderCalculator::class);

        $cases = [
            'Hitam, XXL' => '2XL',
            'Hitam, XXXL' => '3XL',
            'Hitam, XXXXL' => '4XL',
            'Hitam, XXXXXL' => '5XL',
            'Hitam, XXXXXXL' => '6XL',
            'Hitam, XXXXXXXXXL' => '9XL',
            'Hitam, 2XL' => '2XL',
            'Hitam, 5XL' => '5XL',
            'Hitam, XL' => 'XL',
            'Hitam, L' => 'L',
            'Hitam-L' => 'L',
            'Hitam L' => 'L',
            'Hitam, XXXXXL (Jumbo)' => '5XL',
            'xxl' => '2XL',
            'xxxxl' => '4XL',
            'Hitam' => '',
            'Hitam, Reguler' => '',
            '' => '',
        ];

        foreach ($cases as $variation => $expected) {
            $this->assertSame(
                $expected,
                $calculator->detectSizeFromVariation($variation),
                "Variasi '{$variation}' seharusnya menghasilkan size '{$expected}'."
            );
        }
    }

    public function test_color_removes_the_detected_size_including_its_alias(): void
    {
        $calculator = app(OrderCalculator::class);

        $this->assertSame('hitam', $calculator->extractCleanColor('Hitam, XXL', '2XL'));
        $this->assertSame('navy', $calculator->extractCleanColor('Navy, XXXL', '3XL'));
        $this->assertSame('maroon', $calculator->extractCleanColor('Maroon, L', 'L'));
        $this->assertSame('cream', $calculator->extractCleanColor('Cream, XXXXL', '4XL'));
        $this->assertSame('abu', $calculator->extractCleanColor('Abu, XXXXXL', '5XL'));
    }

    public function test_xxl_variation_matches_hpp_entry_stored_as_2xl(): void
    {
        $user = $this->user();

        HppEntry::query()->create([
            'user_id' => $user->id,
            'model' => 'Hoodie',
            'size' => '2XL',
            'hpp' => 85000,
        ]);

        $order = Order::query()->create([
            'user_id' => $user->id,
            'nama_toko' => 'Collection',
            'nama_produk' => 'Jaket Hoodie Premium',
            'sku' => 'HD-HITAM-XXL',
            'nama_variasi' => 'Hitam, XXL',
            'jumlah' => 1,
            'subtotal_produk' => 150000,
            'nomor_pesanan' => 'TEST-SIZE-1',
            'status_marketplace' => 'Completed',
        ]);

        app(OrderCalculator::class)->recalculate($user->id);
        $order->refresh();

        $this->assertSame('Hoodie', $order->fix_model);
        $this->assertSame('2XL', $order->size);
        $this->assertSame('hitam', $order->warna);
        $this->assertSame(85000.0, (float) $order->hpp_unit);
    }

    public function test_hpp_entry_saved_as_xxl_still_matches_detected_2xl(): void
    {
        $user = $this->user();

        HppEntry::query()->create([
            'user_id' => $user->id,
            'model' => 'Sweater',
            'size' => 'XXL',
            'hpp' => 99000,
        ]);

        $order = Order::query()->create([
            'user_id' => $user->id,
            'nama_toko' => 'Collection',
            'nama_produk' => 'Sweater Rajut',
            'sku' => 'SW-HITAM-XXL',
            'nama_variasi' => 'Hitam, XXL',
            'jumlah' => 1,
            'subtotal_produk' => 150000,
            'nomor_pesanan' => 'TEST-SIZE-2',
            'status_marketplace' => 'Completed',
        ]);

        app(OrderCalculator::class)->recalculate($user->id);
        $order->refresh();

        $this->assertSame('Sweater', $order->fix_model);
        $this->assertSame('2XL', $order->size);
        $this->assertSame(99000.0, (float) $order->hpp_unit);
    }

    public function test_alias_expansion_is_generic_for_any_number_of_x(): void
    {
        $calculator = app(OrderCalculator::class);

        $this->assertSame('2XL', $calculator->expandSizeAlias('XXL'));
        $this->assertSame('3XL', $calculator->expandSizeAlias('XXXL'));
        $this->assertSame('4XL', $calculator->expandSizeAlias('XXXXL'));
        $this->assertSame('5XL', $calculator->expandSizeAlias('XXXXXL'));
        $this->assertSame('6XL', $calculator->expandSizeAlias('XXXXXXL'));
        $this->assertSame('10XL', $calculator->expandSizeAlias('XXXXXXXXXXL'));
        $this->assertSame('XL', $calculator->expandSizeAlias('XL'));
        $this->assertSame('L', $calculator->expandSizeAlias('L'));
    }

    private function user(): User
    {
        return User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);
    }
}
