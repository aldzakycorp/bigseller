<?php

namespace App\Http\Controllers;

use App\Models\HppEntry;
use App\Models\Order;
use App\Models\Store;
use App\Services\DashboardStats;
use App\Services\OrderCalculator;
use App\Support\Rekap;
use App\Support\Tanggal;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardStats $stats,
        private readonly OrderCalculator $calculator
    ) {}

    public function index(Request $request)
    {
        $storeFilter = (string) $request->query('store', 'ALL');
        $search = trim((string) $request->query('q', ''));
        $modelFilter = (string) $request->query('model', 'ALL');
        $sizeFilter = (string) $request->query('size', 'ALL');
        $statusFilter = (string) $request->query('status', 'ALL');
        $monthFilter = (string) $request->query('month', 'ALL');
        $dateFrom = trim((string) $request->query('date_from', ''));
        $dateTo = trim((string) $request->query('date_to', ''));
        $dateFrom = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom) === 1 ? $dateFrom : '';
        $dateTo = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo) === 1 ? $dateTo : '';
        $pageSize = (int) $request->query('page_size', 50);
        $pageSize = in_array($pageSize, [25, 50, 100, 500], true) ? $pageSize : 50;

        $stores = Store::query()->orderBy('sort_order')->orderBy('id')->get();
        $activeStore = $storeFilter === 'ALL' ? null : $stores->first(fn ($store) => $store->slug === $storeFilter || $store->name === $storeFilter);

        $orderDates = Order::query()->pluck('waktu_pesanan', 'id');

        $availableMonths = $orderDates
            ->map(fn ($value) => Rekap::monthKey(Tanggal::key($value)))
            ->filter(fn ($value) => preg_match('/^\d{4}-\d{2}$/', $value) === 1)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        $selectedMonthIds = null;

        if ($monthFilter !== 'ALL' && preg_match('/^\d{4}-\d{2}$/', $monthFilter)) {
            $selectedMonthIds = $orderDates
                ->filter(fn ($value) => Rekap::monthKey(Tanggal::key($value)) === $monthFilter)
                ->keys()
                ->all();
        }

        $selectedDateIds = null;
        if ($dateFrom !== '' || $dateTo !== '') {
            $selectedDateIds = $orderDates
                ->filter(function ($value) use ($dateFrom, $dateTo) {
                    $key = Tanggal::key($value);
                    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $key)) {
                        return false;
                    }
                    if ($dateFrom !== '' && $key < $dateFrom) {
                        return false;
                    }
                    if ($dateTo !== '' && $key > $dateTo) {
                        return false;
                    }
                    return true;
                })
                ->keys()
                ->all();
        }

        $query = Order::query();
        $storeIds = $stores->pluck('id')->all();

        if ($storeFilter !== 'ALL') {
            if ($activeStore) {
                $terms = $activeStore->orderTerms();

                $query->where(function ($q) use ($activeStore, $terms) {
                    $q->where('store_id', $activeStore->id);

                    if ($terms !== []) {
                        $q->orWhere(function ($sub) use ($terms) {
                            $sub->whereNull('store_id')
                                ->where(function ($nameQuery) use ($terms) {
                                    foreach ($terms as $term) {
                                        $nameQuery->orWhere('nama_toko', 'like', '%'.$term.'%');
                                    }
                                });
                        });
                    }
                });
            } else {
                $query->whereRaw('1 = 0');
            }
        } else {
            $query->whereIn('store_id', $storeIds);
        }

        if ($modelFilter !== 'ALL') {
            $query->where('fix_model', $modelFilter);
        }

        if ($sizeFilter !== 'ALL') {
            $query->where('size', $sizeFilter);
        }

        if ($statusFilter === 'ACTIVE') {
            $query->where('is_cancelled', false);
        } elseif ($statusFilter === 'MISSING_HPP') {
            $query->where('is_cancelled', false)->where('missing_hpp', true);
        } elseif ($statusFilter === 'CANCELLED') {
            $query->where('is_cancelled', true);
        } elseif ($statusFilter === 'MULTI_ORDER') {
            $query->where('order_count', '>', 1);
        }

        if ($selectedMonthIds !== null) {
            $query->whereIn('id', $selectedMonthIds);
        }

        if ($selectedDateIds !== null) {
            $query->whereIn('id', $selectedDateIds);
        }

        if ($search !== '') {
            $like = "%{$search}%";
            $query->where(function ($q) use ($like) {
                $q->where('nomor_pesanan', 'like', $like)
                    ->orWhere('sku', 'like', $like)
                    ->orWhere('nama_produk', 'like', $like)
                    ->orWhere('nama_variasi', 'like', $like)
                    ->orWhere('warna', 'like', $like)
                    ->orWhere('nama_toko', 'like', $like);
            });
        }

        $aggregate = (clone $query)
            ->where('is_cancelled', false)
            ->selectRaw('COALESCE(SUM(isi), 0) as total_isi')
            ->selectRaw('COALESCE(SUM(dana_kotor), 0) as total_kotor')
            ->selectRaw('COALESCE(SUM(admin), 0) as total_admin')
            ->selectRaw('COALESCE(SUM(pelepasan_dana), 0) as total_release')
            ->selectRaw('COALESCE(SUM(CASE WHEN missing_hpp = 0 THEN hpp ELSE 0 END), 0) as total_hpp')
            ->selectRaw('COALESCE(SUM(CASE WHEN missing_hpp = 0 THEN omset ELSE 0 END), 0) as total_omset')
            ->first();

        $orders = $query->orderBy('id')->paginate($pageSize)->withQueryString();

        $models = HppEntry::query()->distinct()->orderBy('model')->pluck('model')
            ->merge(Order::query()->whereNotNull('fix_model')->distinct()->pluck('fix_model'))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $sizes = collect(OrderCalculator::SIZE_PRIORITY)
            ->merge(HppEntry::query()->distinct()->pluck('size'))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $stats = $this->stats->compute($activeStore, $monthFilter, $dateFrom, $dateTo);

        return view('dashboard', [
            'orders' => $orders,
            'stores' => $stores,
            'models' => $models,
            'sizes' => $sizes,
            'availableMonths' => $availableMonths,
            'stats' => $stats,
            'filters' => [
                'store' => $storeFilter,
                'q' => $search,
                'model' => $modelFilter,
                'size' => $sizeFilter,
                'status' => $statusFilter,
                'month' => $monthFilter,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'page_size' => $pageSize,
            ],
            'aggregate' => $aggregate,
            'comparison' => ($dateFrom !== '' || $dateTo !== '') ? null : $this->stats->compareMonth($activeStore, $monthFilter),
        ]);
    }
}
