<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\SkuModelRule;
use App\Models\User;
use App\Services\OrderCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SkuModelRuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_add_a_sku_model_rule_and_it_takes_priority_when_calculating(): void
    {
        $user = $this->user();

        $response = $this->actingAs($user)->post(route('settings.sku-rules.store'), [
            'sku_keyword' => 'HD',
            'sku_model' => 'Hoodie',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sku_model_rules', [
            'user_id' => $user->id,
            'keyword' => 'HD',
            'model' => 'Hoodie',
        ]);

        $order = Order::query()->create([
            'user_id' => $user->id,
            'nama_toko' => 'Collection',
            'nama_produk' => 'Jaket Fleece Premium',
            'sku' => 'HD-HITAM-L',
            'nama_variasi' => 'Hitam, L',
            'jumlah' => 1,
            'subtotal_produk' => 150000,
            'nomor_pesanan' => 'TEST-SKU-1',
            'status_marketplace' => 'Completed',
        ]);

        app(OrderCalculator::class)->recalculate($user->id);
        $order->refresh();

        $this->assertSame('Hoodie', $order->model2);
        $this->assertSame('Hoodie', $order->fix_model);
        $this->assertSame('L', $order->size);
    }

    public function test_the_longest_matching_keyword_wins(): void
    {
        $user = $this->user();

        SkuModelRule::query()->create(['user_id' => $user->id, 'keyword' => 'HD', 'model' => 'Hoodie']);
        SkuModelRule::query()->create(['user_id' => $user->id, 'keyword' => 'HDP', 'model' => 'Pendek']);

        $model = app(OrderCalculator::class)->detectModelKeyword('HDP-HITAM-L', [], app(OrderCalculator::class)->skuModelRulesFor($user->id));

        $this->assertSame('Pendek', $model);
    }

    public function test_duplicate_keywords_are_rejected_for_the_same_user(): void
    {
        $user = $this->user();

        $this->actingAs($user)->post(route('settings.sku-rules.store'), [
            'sku_keyword' => 'HD',
            'sku_model' => 'Hoodie',
        ]);

        $response = $this->actingAs($user)
            ->from(route('settings.index'))
            ->post(route('settings.sku-rules.store'), [
                'sku_keyword' => 'hd',
                'sku_model' => 'Hoodie',
            ]);

        $response->assertRedirect(route('settings.index'));
        $response->assertSessionHasErrors('sku_keyword');
        $this->assertSame(1, SkuModelRule::query()->count());
    }

    public function test_user_can_update_and_delete_their_rule(): void
    {
        $user = $this->user();
        $rule = SkuModelRule::query()->create(['user_id' => $user->id, 'keyword' => 'HD', 'model' => 'Hoodie']);

        $this->actingAs($user)
            ->patch(route('settings.sku-rules.update', $rule), [
                'sku_keyword' => 'HOD',
                'sku_model' => 'Hoodie Premium',
            ])
            ->assertRedirect();

        $rule->refresh();
        $this->assertSame('HOD', $rule->keyword);
        $this->assertSame('Hoodie Premium', $rule->model);

        $this->actingAs($user)
            ->delete(route('settings.sku-rules.destroy', $rule))
            ->assertRedirect();

        $this->assertDatabaseMissing('sku_model_rules', ['id' => $rule->id]);
    }

    public function test_rules_are_isolated_between_users(): void
    {
        $owner = $this->user('owner@example.com');
        $other = $this->user('other@example.com');

        $rule = SkuModelRule::query()->create(['user_id' => $owner->id, 'keyword' => 'HD', 'model' => 'Hoodie']);

        $this->actingAs($other)
            ->delete(route('settings.sku-rules.destroy', $rule))
            ->assertNotFound();

        $this->assertDatabaseHas('sku_model_rules', ['id' => $rule->id]);
    }

    private function user(string $email = 'admin@example.com'): User
    {
        return User::create([
            'name' => 'Admin',
            'email' => $email,
            'password' => 'password',
        ]);
    }
}
