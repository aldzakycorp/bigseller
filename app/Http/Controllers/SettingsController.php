<?php

namespace App\Http\Controllers;

use App\Models\AdRecord;
use App\Models\HppEntry;
use App\Models\Order;
use App\Models\Setting;
use App\Models\SkuModelRule;
use App\Models\Store;
use App\Services\OrderCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class SettingsController extends Controller
{
    public function __construct(private readonly OrderCalculator $calculator) {}

    public function index()
    {
        $stores = Store::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $orderCounts = Order::query()
            ->whereNotNull('store_id')
            ->selectRaw('store_id, COUNT(*) as total')
            ->groupBy('store_id')
            ->pluck('total', 'store_id');

        $adCounts = AdRecord::query()
            ->whereNotNull('store_id')
            ->selectRaw('store_id, COUNT(*) as total')
            ->groupBy('store_id')
            ->pluck('total', 'store_id');

        $storeStats = $stores->mapWithKeys(fn (Store $store) => [
            $store->id => [
                'name' => $store->name,
                'orders' => (int) ($orderCounts[$store->id] ?? 0),
                'ads' => (int) ($adCounts[$store->id] ?? 0),
            ],
        ]);

        return view('settings', [
            'orderCount' => Order::query()->count(),
            'adCount' => AdRecord::query()->count(),
            'stores' => $stores,
            'storeStats' => $storeStats,
            'includeTrxFee' => Setting::bool('include_trx_fee'),
            'includeShopVoucher' => Setting::bool('include_shop_voucher'),
            'skuModelRules' => SkuModelRule::query()
                ->orderByRaw('LENGTH(keyword) DESC')
                ->orderBy('id')
                ->get(),
            'skuModelOptions' => HppEntry::query()
                ->select('model')
                ->distinct()
                ->orderBy('model')
                ->pluck('model')
                ->merge(OrderCalculator::DEFAULT_MODELS)
                ->filter()
                ->unique()
                ->values(),
        ]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'include_trx_fee' => ['nullable', 'boolean'],
            'include_shop_voucher' => ['nullable', 'boolean'],
        ]);

        Setting::put('include_trx_fee', $request->boolean('include_trx_fee'));
        Setting::put('include_shop_voucher', $request->boolean('include_shop_voucher'));

        $this->calculator->recalculate();

        return back()->with('success', 'Pengaturan kalkulasi diperbarui dan seluruh baris dihitung ulang.');
    }

    public function storeStore(Request $request)
    {
        $data = $this->validateStore($request);
        $userId = (int) $request->user()->id;

        $data['slug'] = $this->uniqueSlug($userId, $data['name']);
        $data['sort_order'] = ((int) Store::query()->max('sort_order')) + 1;

        Store::query()->create($data);

        return back()->with('success', 'Toko baru berhasil dibuat.');
    }

    public function updateStore(Request $request, Store $store)
    {
        $data = $this->validateStore($request, $store);
        $oldName = $store->name;

        $store->update($data);

        if ($oldName !== $store->name) {
            AdRecord::query()
                ->where('store_id', $store->id)
                ->update(['store' => $store->name]);
        }

        return back()->with('success', 'Nama toko dan menu sidebar berhasil diperbarui.');
    }

    public function destroyStore(Store $store)
    {
        if (Store::query()->count() <= 1) {
            return back()->with('error', 'Minimal harus ada satu toko. Buat toko lain sebelum menghapus toko ini.');
        }

        $storeName = $store->name;

        DB::transaction(function () use ($store) {
            Order::query()->where('store_id', $store->id)->delete();
            AdRecord::query()->where('store_id', $store->id)->delete();
            $store->delete();
        });

        $this->calculator->recalculate();

        return back()->with('success', "Toko {$storeName} beserta pesanan dan iklannya berhasil dihapus.");
    }

    public function storeSkuRule(Request $request)
    {
        $data = $this->validateSkuRule($request);
        $userId = (int) $request->user()->id;

        if ($this->skuKeywordExists($userId, $data['keyword'])) {
            return back()->withInput()->withErrors([
                'sku_keyword' => 'Kata kunci "'.$data['keyword'].'" sudah dipakai aturan lain.',
            ]);
        }

        $data['sort_order'] = ((int) SkuModelRule::query()->max('sort_order')) + 1;

        SkuModelRule::query()->create($data);

        $this->calculator->recalculate();

        return back()->with('success', 'Aturan SKU "'.$data['keyword'].'" → model '.$data['model'].' ditambahkan dan pesanan dihitung ulang.');
    }

    public function updateSkuRule(Request $request, SkuModelRule $rule)
    {
        $data = $this->validateSkuRule($request);
        $userId = (int) $request->user()->id;

        if ($this->skuKeywordExists($userId, $data['keyword'], (int) $rule->id)) {
            return back()->withInput()->withErrors([
                'sku_keyword' => 'Kata kunci "'.$data['keyword'].'" sudah dipakai aturan lain.',
            ]);
        }

        $rule->update($data);

        $this->calculator->recalculate();

        return back()->with('success', 'Aturan SKU "'.$rule->keyword.'" berhasil diperbarui dan pesanan dihitung ulang.');
    }

    public function destroySkuRule(SkuModelRule $rule)
    {
        $label = $rule->keyword.' → '.$rule->model;

        $rule->delete();

        $this->calculator->recalculate();

        return back()->with('success', "Aturan SKU {$label} dihapus dan pesanan dihitung ulang.");
    }

    private function validateSkuRule(Request $request): array
    {
        $data = $request->validate([
            'sku_keyword' => ['required', 'string', 'max:50'],
            'sku_model' => ['required', 'string', 'max:100'],
        ]);

        return [
            'keyword' => trim((string) $data['sku_keyword']),
            'model' => trim((string) $data['sku_model']),
        ];
    }

    private function skuKeywordExists(int $userId, string $keyword, ?int $ignoreId = null): bool
    {
        return SkuModelRule::query()
            ->withoutGlobalScope('user')
            ->where('user_id', $userId)
            ->whereRaw('LOWER(keyword) = ?', [mb_strtolower($keyword)])
            ->when($ignoreId !== null, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists();
    }

    private function validateStore(Request $request, ?Store $store = null): array
    {
        $data = $request->validate([
            'name' => [
                'required', 'string', 'max:100',
                Rule::unique('stores', 'name')
                    ->where(fn ($query) => $query->where('user_id', $request->user()->id))
                    ->ignore($store?->id),
            ],
            'bigseller_name' => ['required', 'string', 'max:100'],
            'ads_name' => ['required', 'string', 'max:100'],
        ]);

        return array_map(fn ($value) => trim((string) $value), $data);
    }

    private function uniqueSlug(int $userId, string $name): string
    {
        $base = Str::slug($name) ?: 'toko';
        $slug = $base;
        $suffix = 2;

        while (Store::query()
            ->withoutGlobalScope('user')
            ->where('user_id', $userId)
            ->where('slug', $slug)
            ->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $request->user()->update([
            'password' => Hash::make($data['password']),
        ]);

        $request->session()->regenerate();

        return back()->with('success', 'Password berhasil diperbarui.');
    }
}
