<?php

namespace App\Http\Controllers;

use App\Models\AdRecord;
use App\Models\Order;
use App\Models\Store;
use App\Services\SpreadsheetImporter;
use App\Support\Rekap;
use App\Support\Tanggal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdController extends Controller
{
    public function __construct(private readonly SpreadsheetImporter $importer) {}

    public function index(Request $request)
    {
        $stores = Store::query()->orderBy('sort_order')->orderBy('id')->get();
        $storeFilter = (string) $request->query('store', 'ALL');
        $activeStore = $storeFilter === 'ALL' ? null : $stores->first(fn ($store) => $store->slug === $storeFilter || $store->name === $storeFilter);

        $storeIds = $stores->pluck('id')->all();

        $query = AdRecord::query();
        if ($storeFilter !== 'ALL') {
            if ($activeStore) {
                $this->applyStoreAdFilter($query, $activeStore);
            } else {
                $query->whereRaw('1 = 0');
            }
        } else {
            $query->whereIn('store_id', $storeIds);
        }

        $records = $query->orderByDesc('date')->orderByDesc('id')->get();

        $cards = [];
        foreach ($stores as $store) {
            $cards[$store->name] = [
                'name' => $store->name,
                'slug' => $store->slug,
                'spend' => 0.0,
                'gmv' => 0.0,
                'count' => 0,
            ];
        }

        foreach (AdRecord::query()->whereIn('store_id', $storeIds)->cursor() as $ad) {
            $store = $this->matchAdStore($stores, $ad);
            if (! $store) {
                continue;
            }

            $key = $store->name;
            $cards[$key]['spend'] += (float) $ad->cost;
            $cards[$key]['gmv'] += (float) $ad->gmv;
            $cards[$key]['count']++;
        }

        $dailyStats = [];

        foreach (Order::query()->whereIn('store_id', $storeIds)->select(['id', 'store_id', 'nama_toko', 'waktu_pesanan', 'isi', 'dana_kotor', 'nomor_pesanan', 'is_cancelled', 'status_marketplace'])->cursor() as $order) {
            if ($order->is_cancelled) {
                continue;
            }

            if (strtoupper(trim((string) $order->status_marketplace)) === 'MATCHED') {
                continue;
            }

            $dateKey = Tanggal::key($order->waktu_pesanan);
            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateKey)) {
                continue;
            }

            $store = $this->matchOrderStore($stores, $order);
            if (! $store) {
                continue;
            }

            $storeKey = $store->id;
            $stats = $dailyStats[$dateKey][$storeKey] ?? ['pcs' => 0.0, 'revenue' => 0.0, 'orders' => []];
            $stats['pcs'] += (float) $order->isi;
            $stats['revenue'] += (float) $order->dana_kotor;
            $stats['orders'][$order->nomor_pesanan ?: ('row-'.$order->id)] = true;
            $dailyStats[$dateKey][$storeKey] = $stats;
        }

        $daily = [];

        foreach ($records as $ad) {
            $dateKey = Tanggal::key($ad->date);
            $store = $this->matchAdStore($stores, $ad);
            if (! $store) {
                continue;
            }

            $storeKey = $store->id;
            $key = $dateKey.'|'.$storeKey;

            if (! isset($daily[$key])) {
                $stats = $dailyStats[$dateKey][$storeKey] ?? ['pcs' => 0.0, 'revenue' => 0.0, 'orders' => []];
                $daily[$key] = [
                    'date' => $dateKey,
                    'store' => $store->name,
                    'rows' => 0,
                    'sold' => (float) $stats['pcs'],
                    'orders' => count($stats['orders']),
                    'revenue' => (float) $stats['revenue'],
                    'cost' => 0.0,
                ];
            }

            $daily[$key]['rows']++;
            $daily[$key]['cost'] += (float) $ad->cost;
        }

        foreach ($daily as &$day) {
            $day['roas'] = $day['cost'] > 0 ? $day['revenue'] / $day['cost'] : null;
            $day['costPerOrder'] = $day['orders'] > 0 ? $day['cost'] / $day['orders'] : null;
        }
        unset($day);

        $months = [];

        foreach ($daily as $day) {
            $months[Rekap::monthKey($day['date'])]['days'][] = $day;
        }

        foreach ($months as &$month) {
            usort($month['days'], fn ($a, $b) => strcmp($b['date'], $a['date']) ?: strcmp($a['store'], $b['store']));
            $cost = array_sum(array_column($month['days'], 'cost'));
            $revenue = array_sum(array_column($month['days'], 'revenue'));
            $orders = array_sum(array_column($month['days'], 'orders'));
            $month['totals'] = [
                'count' => array_sum(array_column($month['days'], 'rows')),
                'sold' => array_sum(array_column($month['days'], 'sold')),
                'orders' => $orders,
                'revenue' => $revenue,
                'cost' => $cost,
                'roas' => $cost > 0 ? $revenue / $cost : null,
                'costPerOrder' => $orders > 0 ? $cost / $orders : null,
            ];
        }
        unset($month);

        $months = Rekap::sortMonths($months);

        return view('ads', [
            'records' => $records,
            'months' => $months,
            'cards' => $cards,
            'stores' => $stores,
            'storeFilter' => $storeFilter,
            'activeStore' => $activeStore,
            'totalAds' => AdRecord::query()->count(),
        ]);
    }

    public function import(Request $request)
    {
        $request->validate([
            'ads_files.*' => ['nullable', 'file', 'extensions:xlsx,xls,csv,txt', 'max:20480'],
            'ads_file' => ['nullable', 'file', 'extensions:xlsx,xls,csv,txt', 'max:20480'],
            'store' => ['nullable', 'string', 'max:100'],
        ]);

        $files = $request->file('ads_files', []);
        if ($request->hasFile('ads_file')) {
            $files[] = $request->file('ads_file');
        }

        if (count($files) === 0) {
            return back()->with('error', 'Pilih minimal satu file iklan.');
        }

        $forcedStore = $request->input('store');
        $messages = [];
        $errors = [];

        foreach ($files as $file) {
            try {
                $result = $this->importer->importAdsFile($file, $forcedStore);
                $messages[] = "{$result['file']}: {$result['count']} baris iklan toko {$result['store']} senilai Rp ".number_format((int) round($result['spend']), 0, ',', '.')." ({$result['inserted']} baru, {$result['updated']} diperbarui, {$result['unchanged']} tidak berubah)";
            } catch (\Throwable $e) {
                $errors[] = $file->getClientOriginalName().' - '.$e->getMessage();
            }
        }

        if (count($errors) > 0) {
            return back()->with('error', 'Sebagian file gagal diproses: '.implode(' | ', $errors));
        }

        return redirect()->route('ads.index')->with('success', 'Berhasil mengimpor iklan. '.implode(' | ', $messages));
    }

    public function storeManual(Request $request)
    {
        $data = $request->validate([
            'store' => ['required', 'string', 'max:100'],
            'campaign_name' => ['nullable', 'string', 'max:255'],
            'cost' => ['required', 'numeric', 'gt:0'],
        ]);

        $userId = (int) Auth::id();
        $value = trim($data['store']);
        $stores = Store::query()->get();

        $store = ctype_digit($value)
            ? $stores->firstWhere('id', (int) $value)
            : $stores->first(fn ($s) => $s->slug === $value || $s->name === $value);

        if (! $store) {
            $storeId = Store::resolveId($userId, $value, 'ads');
            $store = $storeId ? $stores->firstWhere('id', $storeId) : null;
        }

        if (! $store) {
            return back()->with('error', 'Toko tidak ditemukan.');
        }

        $storeName = $store->name;
        $storeId = $store->id;
        $date = now()->toDateString();
        $campaignName = trim((string) ($data['campaign_name'] ?? '')) ?: 'Biaya Iklan Manual ('.$storeName.')';

        $matches = AdRecord::query()
            ->where('store_id', $storeId)
            ->where('date', $date)
            ->whereRaw('LOWER(TRIM(campaign_name)) = ?', [mb_strtolower($campaignName)])
            ->orderByDesc('id')
            ->get();

        $existing = $matches->first();

        if ($existing) {
            if ($matches->count() > 1) {
                AdRecord::query()->whereIn('id', $matches->slice(1)->pluck('id'))->delete();
            }

            $existing->cost = (float) $data['cost'];
            $existing->store = $storeName;
            $existing->campaign_name = $campaignName;
            $existing->save();

            return back()->with('success', 'Biaya iklan manual diperbarui dengan nilai baru (menimpa data lama tanpa duplikat).');
        }

        AdRecord::query()->create([
            'user_id' => $userId,
            'store_id' => $storeId,
            'store' => $storeName,
            'source_file' => ($store->ads_name ?: $storeName).' (Manual)',
            'date' => $date,
            'campaign_name' => $campaignName,
            'views' => 0,
            'clicks' => 0,
            'sold' => 0,
            'gmv' => 0,
            'cost' => $data['cost'],
        ]);

        return back()->with('success', 'Biaya iklan manual berhasil ditambahkan.');
    }

    public function updateCost(Request $request, AdRecord $ad)
    {
        $data = $request->validate([
            'cost' => ['required', 'numeric', 'min:0'],
        ]);

        $ad->cost = $data['cost'];
        $ad->save();

        return response()->json(['ok' => true, 'cost' => $ad->cost]);
    }

    public function destroy(AdRecord $ad)
    {
        $ad->delete();

        return back()->with('success', 'Baris biaya iklan dihapus.');
    }

    public function clear()
    {
        AdRecord::query()->delete();

        return back()->with('success', 'Seluruh data iklan telah direset.');
    }

    private function matchOrderStore($stores, Order $order): ?Store
    {
        if ($order->store_id) {
            $match = $stores->firstWhere('id', (int) $order->store_id);

            if ($match) {
                return $match;
            }
        }

        $name = strtolower((string) $order->nama_toko);

        foreach ($stores as $store) {
            foreach ($store->orderTerms() as $term) {
                if ($term !== '' && str_contains($name, strtolower($term))) {
                    return $store;
                }
            }
        }

        return null;
    }

    private function matchAdStore($stores, AdRecord $ad): ?Store
    {
        if ($ad->store_id) {
            $match = $stores->firstWhere('id', (int) $ad->store_id);

            if ($match) {
                return $match;
            }
        }

        $name = strtolower((string) $ad->store);

        foreach ($stores as $store) {
            foreach ($store->adsTerms() as $term) {
                if ($term !== '' && str_contains($name, strtolower($term))) {
                    return $store;
                }
            }
        }

        return null;
    }

    private function applyStoreAdFilter(Builder $query, Store $store): void
    {
        $terms = $store->adsTerms();

        $query->where(function (Builder $q) use ($store, $terms) {
            $q->where('store_id', $store->id);

            if ($terms !== []) {
                $q->orWhere(function (Builder $sub) use ($terms) {
                    $sub->whereNull('store_id')
                        ->where(function (Builder $nameQuery) use ($terms) {
                            foreach ($terms as $term) {
                                $nameQuery->orWhere('store', 'like', '%'.$term.'%');
                            }
                        });
                });
            }
        });
    }

    public function clearByStore(Request $request)
    {
        $data = $request->validate([
            'store_id' => ['nullable', 'integer'],
            'store' => ['nullable', 'string', 'max:100'],
        ]);

        $store = null;

        if (! empty($data['store_id'])) {
            $store = Store::query()->find($data['store_id']);
        }

        if (! $store && ! empty($data['store'])) {
            $storeId = Store::resolveId((int) Auth::id(), $data['store'], 'ads');
            $store = $storeId ? Store::query()->find($storeId) : null;
        }

        if (! $store) {
            return back()->with('error', 'Toko tidak ditemukan.');
        }

        $count = AdRecord::query()->where('store_id', $store->id)->count();
        AdRecord::query()->where('store_id', $store->id)->delete();

        return back()->with('success', "Berhasil menghapus {$count} baris iklan toko {$store->name}.");
    }
}
