<?php

namespace App\Http\Controllers;

use App\Models\AdRecord;
use App\Models\Order;
use App\Models\Store;
use App\Support\AdsAllocator;
use App\Support\Rekap;
use App\Support\Tanggal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class StoreController extends Controller
{
    public function all(Request $request)
    {
        return $this->render('Semua Toko', $request);
    }

    public function allIklan(Request $request)
    {
        return $this->renderIklan('Semua Toko', $request);
    }

    public function allKeuangan(Request $request)
    {
        return $this->renderKeuangan('Semua Toko', $request);
    }

    public function allSaldo(Request $request)
    {
        return $this->renderSaldo('Semua Toko', $request);
    }

    public function allSaldoCair(Request $request)
    {
        return $this->renderSaldoCair('Semua Toko', $request);
    }

    public function quick(Request $request)
    {
        return $this->render('Pesanan Kilat', $request);
    }

    public function show(Store $store, Request $request)
    {
        return $this->render($store->name, $request, $store);
    }

    public function showIklan(Store $store, Request $request)
    {
        return $this->renderIklan($store->name, $request, $store);
    }

    public function showKeuangan(Store $store, Request $request)
    {
        return $this->renderKeuangan($store->name, $request, $store);
    }

    public function showSaldo(Store $store, Request $request)
    {
        return $this->renderSaldo($store->name, $request, $store);
    }

    public function showSaldoCair(Store $store, Request $request)
    {
        return $this->renderSaldoCair($store->name, $request, $store);
    }

    private function render(string $store, Request $request, ?Store $storeRecord = null)
    {
        $storeRecord = $storeRecord ?: $this->resolveStore($store);
        $search = trim((string) $request->query('q', ''));
        $monthFilter = trim((string) $request->query('month', ''));
        $dateFrom = trim((string) $request->query('date_from', ''));
        $dateTo = trim((string) $request->query('date_to', ''));
        $dateFrom = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom) === 1 ? $dateFrom : '';
        $dateTo = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo) === 1 ? $dateTo : '';

        $registeredStoreIds = Store::query()->pluck('id')->all();
        $orderQuery = Order::query()->orderByDesc('waktu_pesanan')->orderByDesc('id');

        if ($store === 'Pesanan Kilat') {
            $orderQuery->whereIn('store_id', $registeredStoreIds)
                ->whereRaw('UPPER(TRIM(status_marketplace)) = ?', ['MATCHED']);
        } elseif ($store === 'Semua Toko') {
            $orderQuery->whereIn('store_id', $registeredStoreIds)
                ->whereRaw("UPPER(TRIM(COALESCE(status_marketplace, ''))) <> ?", ['MATCHED']);
        } else {
            $orderQuery->whereRaw("UPPER(TRIM(COALESCE(status_marketplace, ''))) <> ?", ['MATCHED']);

            if ($storeRecord) {
                $this->applyStoreOrderFilter($orderQuery, $storeRecord);
            } else {
                $orderQuery->whereRaw('1 = 0');
            }
        }

        if ($search !== '') {
            $like = "%{$search}%";
            $orderQuery->where(function ($q) use ($like) {
                $q->where('nomor_pesanan', 'like', $like)
                    ->orWhere('sku', 'like', $like)
                    ->orWhere('nama_produk', 'like', $like)
                    ->orWhere('nama_variasi', 'like', $like)
                    ->orWhere('warna', 'like', $like);
            });
        }

        $orders = $orderQuery->get();
        $adsQuery = AdRecord::query()->orderByDesc('date')->orderByDesc('id');

        if ($store === 'Semua Toko') {
            $adsQuery->whereIn('store_id', $registeredStoreIds);
        } elseif ($store !== 'Pesanan Kilat') {
            if ($storeRecord) {
                $this->applyStoreAdFilter($adsQuery, $storeRecord);
            } else {
                $adsQuery->whereRaw('1 = 0');
            }
        }

        $ads = $store === 'Pesanan Kilat' ? collect() : $adsQuery->get();

        if ($dateFrom !== '' || $dateTo !== '') {
            $orders = $orders->filter(function ($order) use ($dateFrom, $dateTo) {
                $key = Tanggal::key($order->waktu_pesanan);
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $key)) return false;
                if ($dateFrom !== '' && $key < $dateFrom) return false;
                if ($dateTo !== '' && $key > $dateTo) return false;
                return true;
            })->values();

            $ads = $ads->filter(function ($ad) use ($dateFrom, $dateTo) {
                $key = Tanggal::key($ad->date);
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $key)) return false;
                if ($dateFrom !== '' && $key < $dateFrom) return false;
                if ($dateTo !== '' && $key > $dateTo) return false;
                return true;
            })->values();
        }

        $months = [];

        foreach ($orders as $order) {
            $monthKey = Rekap::monthKey(Tanggal::key($order->waktu_pesanan));
            $months[$monthKey]['orders'][] = $order;
        }

        foreach ($ads as $ad) {
            $monthKey = Rekap::monthKey(Tanggal::key($ad->date));
            $months[$monthKey]['ads'][] = $ad;
        }

        foreach ($months as &$month) {
            $month['orders'] = collect($month['orders'] ?? []);
            $month['ads'] = collect($month['ads'] ?? []);
            $month['metrics'] = Rekap::metrics($month['orders'], $month['ads']);

            $dates = [];

            foreach ($month['orders'] as $order) {
                $dates[Tanggal::key($order->waktu_pesanan)] = true;
            }

            foreach ($month['ads'] as $ad) {
                $dates[Tanggal::key($ad->date)] = true;
            }

            $month['days'] = count($dates);
        }
        unset($month);

        $months = Rekap::sortMonths($months);
        $availableMonths = array_keys($months);
        $activeMonthKey = isset($months[$monthFilter]) ? $monthFilter : ($availableMonths[0] ?? null);
        $activeMonth = $activeMonthKey !== null ? $months[$activeMonthKey] : null;

        $days = [];

        if ($activeMonth) {
            foreach ($activeMonth['orders'] as $order) {
                $days[Tanggal::key($order->waktu_pesanan)]['orders'][] = $order;
            }

            foreach ($activeMonth['ads'] as $ad) {
                $days[Tanggal::key($ad->date)]['ads'][] = $ad;
            }

            foreach ($days as &$day) {
                $day['orders'] = collect($day['orders'] ?? []);
                $day['ads'] = collect($day['ads'] ?? []);
                $day['metrics'] = Rekap::metrics($day['orders'], $day['ads']);
                AdsAllocator::allocate($day['orders'], (float) $day['metrics']['ads']);
            }
            unset($day);

            $days = Rekap::sortGroups($days);
        }

        $totals = $activeMonth['metrics'] ?? Rekap::metrics(collect(), collect());

        return view('store', [
            'store' => $store,
            'storeRecord' => $storeRecord,
            'storeSlug' => $storeRecord?->slug,
            'storeRoutes' => $this->routesFor($storeRecord, $store),
            'sourceFile' => $storeRecord
                ? ($storeRecord->ads_name ?: $storeRecord->name)
                : match ($store) {
                    'Pesanan Kilat' => 'Status MATCHED',
                    'Semua Toko' => 'Semua Toko',
                    default => '-',
                },
            'months' => $months,
            'totals' => $totals,
            'availableMonths' => $availableMonths,
            'activeMonthKey' => $activeMonthKey,
            'activeMonth' => $activeMonth,
            'days' => $days,
            'search' => $search,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
        ]);
    }

    private function renderIklan(string $store, Request $request, ?Store $storeRecord = null)
    {
        $storeRecord = $storeRecord ?: $this->resolveStore($store);
        [$dateFrom, $dateTo] = $this->dateRange($request);

        $registeredStoreIds = Store::query()->pluck('id')->all();

        $recordsQuery = AdRecord::query()->orderBy('date')->orderBy('id');
        if ($store === 'Semua Toko') {
            $recordsQuery->whereIn('store_id', $registeredStoreIds);
        } elseif ($storeRecord) {
            $this->applyStoreAdFilter($recordsQuery, $storeRecord);
        } else {
            $recordsQuery->whereRaw('1 = 0');
        }
        $records = $this->filterAdsByDateRange($recordsQuery->get(), $dateFrom, $dateTo);

        $orderQuery = Order::query()->select(['nama_toko', 'store_id', 'waktu_pesanan', 'isi', 'dana_kotor', 'nomor_pesanan', 'is_cancelled', 'status_marketplace']);
        if ($store === 'Semua Toko') {
            $orderQuery->whereIn('store_id', $registeredStoreIds);
        } elseif ($storeRecord) {
            $this->applyStoreOrderFilter($orderQuery, $storeRecord);
        } else {
            $orderQuery->whereRaw('1 = 0');
        }

        $dailyStats = [];
        foreach ($orderQuery->get() as $order) {
            if ($order->is_cancelled || strtoupper(trim((string) $order->status_marketplace)) === 'MATCHED') {
                continue;
            }
            $dateKey = Tanggal::key($order->waktu_pesanan);
            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateKey)) {
                continue;
            }
            if ($dateFrom !== '' && $dateKey < $dateFrom) {
                continue;
            }
            if ($dateTo !== '' && $dateKey > $dateTo) {
                continue;
            }
            $s = $dailyStats[$dateKey] ?? ['pcs' => 0.0, 'revenue' => 0.0, 'orders' => []];
            $s['pcs'] += (float) $order->isi;
            $s['revenue'] += (float) $order->dana_kotor;
            $s['orders'][$order->nomor_pesanan ?: uniqid()] = true;
            $dailyStats[$dateKey] = $s;
        }

        $daily = [];
        foreach ($records as $ad) {
            $dateKey = Tanggal::key($ad->date);
            if (! isset($daily[$dateKey])) {
                $stats = $dailyStats[$dateKey] ?? ['pcs' => 0.0, 'revenue' => 0.0, 'orders' => []];
                $daily[$dateKey] = [
                    'date' => $dateKey,
                    'rows' => 0,
                    'sold' => (float) $stats['pcs'],
                    'orders' => count($stats['orders']),
                    'revenue' => (float) $stats['revenue'],
                    'cost' => 0.0,
                ];
            }
            $daily[$dateKey]['rows']++;
            $daily[$dateKey]['cost'] += (float) $ad->cost;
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
            krsort($month['days']);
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

        $totalSpend = $records->sum('cost');
        $totalRows = $records->count();

        return view('store-iklan', [
            'store' => $store,
            'storeRecord' => $storeRecord,
            'storeSlug' => $storeRecord?->slug,
            'storeRoutes' => $this->routesFor($storeRecord, $store),
            'months' => $months,
            'records' => $records,
            'totalSpend' => $totalSpend,
            'totalRows' => $totalRows,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
        ]);
    }

    private function renderKeuangan(string $store, Request $request, ?Store $storeRecord = null)
    {
        $storeRecord = $storeRecord ?: $this->resolveStore($store);
        $monthFilter = trim((string) $request->query('month', ''));
        [$dateFrom, $dateTo] = $this->dateRange($request);

        $registeredStoreIds = Store::query()->pluck('id')->all();

        $orderQuery = Order::query()
            ->where('is_cancelled', false)
            ->orderByDesc('waktu_pesanan');

        if ($store === 'Semua Toko') {
            $orderQuery->whereIn('store_id', $registeredStoreIds)
                ->whereRaw("UPPER(TRIM(COALESCE(status_marketplace, ''))) <> ?", ['MATCHED']);
        } elseif ($storeRecord) {
            $this->applyStoreOrderFilter($orderQuery, $storeRecord);
        } else {
            $orderQuery->whereRaw('1 = 0');
        }

        $orders = $this->filterOrdersByDateRange($orderQuery->get(), $dateFrom, $dateTo);

        $adsQuery = AdRecord::query();
        if ($store === 'Semua Toko') {
            $adsQuery->whereIn('store_id', $registeredStoreIds);
        } elseif ($storeRecord) {
            $this->applyStoreAdFilter($adsQuery, $storeRecord);
        } else {
            $adsQuery->whereRaw('1 = 0');
        }
        $ads = $this->filterAdsByDateRange($adsQuery->get(), $dateFrom, $dateTo);

        // Kelompokkan per bulan
        $months = [];
        foreach ($orders as $order) {
            $mk = Rekap::monthKey(Tanggal::key($order->waktu_pesanan));
            $months[$mk]['orders'][] = $order;
        }
        foreach ($ads as $ad) {
            $mk = Rekap::monthKey(Tanggal::key($ad->date));
            $months[$mk]['ads'][] = $ad;
        }
        foreach ($months as &$month) {
            $month['orders'] = collect($month['orders'] ?? []);
            $month['ads'] = collect($month['ads'] ?? []);
            $month['metrics'] = Rekap::metrics($month['orders'], $month['ads']);
            $month['days'] = $this->countDays($month['orders'], $month['ads']);
        }
        unset($month);
        $months = Rekap::sortMonths($months);

        $availableMonths = array_keys($months);
        $activeMonthKey = isset($months[$monthFilter]) ? $monthFilter : ($availableMonths[0] ?? null);
        $activeMonth = $activeMonthKey ? $months[$activeMonthKey] : null;
        $totals = Rekap::metrics($orders, $ads);
        $totalDays = $this->countDays($orders, $ads);

        return view('store-keuangan', [
            'store' => $store,
            'storeRecord' => $storeRecord,
            'storeSlug' => $storeRecord?->slug,
            'storeRoutes' => $this->routesFor($storeRecord, $store),
            'months' => $months,
            'totals' => $totals,
            'totalDays' => $totalDays,
            'availableMonths' => $availableMonths,
            'activeMonthKey' => $activeMonthKey,
            'activeMonth' => $activeMonth,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
        ]);
    }

    private function renderSaldo(string $store, Request $request, ?Store $storeRecord = null)
    {
        $storeRecord = $storeRecord ?: $this->resolveStore($store);
        $monthFilter = trim((string) $request->query('month', ''));
        [$dateFrom, $dateTo] = $this->dateRange($request);

        $registeredStoreIds = Store::query()->pluck('id')->all();

        $orderQuery = Order::query()->orderByDesc('waktu_pesanan')->orderByDesc('id');
        $orderQuery->whereRaw("UPPER(TRIM(COALESCE(status_marketplace, ''))) <> ?", ['MATCHED']);

        if ($store === 'Semua Toko') {
            $orderQuery->whereIn('store_id', $registeredStoreIds);
        } else {
            if ($storeRecord) {
                $this->applyStoreOrderFilter($orderQuery, $storeRecord);
            } else {
                $orderQuery->whereRaw('1 = 0');
            }
        }

        $orders = $this->filterOrdersByDateRange($orderQuery->get(), $dateFrom, $dateTo);

        $buckets = [];
        foreach ($orders as $order) {
            $buckets[Rekap::monthKey(Tanggal::key($order->waktu_pesanan))][] = $order;
        }
        $buckets = Rekap::sortMonths($buckets);

        $availableMonths = array_keys($buckets);
        $activeMonthKey = isset($buckets[$monthFilter]) ? $monthFilter : ($availableMonths[0] ?? null);
        $activeOrders = $activeMonthKey ? collect($buckets[$activeMonthKey]) : collect();

        $statusLabels = [
            'SHIPPING' => 'Shipping',
            'COMPLETED' => 'Completed',
            'PROCESSED' => 'Processed',
            'UNPAID' => 'Unpaid',
            'CANCELLATION' => 'Cancellation',
        ];
        $statusOrder = ['SHIPPING', 'COMPLETED', 'PROCESSED', 'UNPAID', 'CANCELLATION'];

        $byStatus = [];
        foreach ($activeOrders as $order) {
            $status = strtoupper(trim((string) $order->status_marketplace)) ?: 'TANPA STATUS';
            $byStatus[$status][] = $order;
        }

        $groups = [];
        foreach (array_unique(array_merge($statusOrder, array_keys($byStatus))) as $status) {
            if (! isset($byStatus[$status])) {
                continue;
            }

            $rows = collect($byStatus[$status]);
            $group = $this->saldoGroup($status, $rows, $statusLabels[$status] ?? $status);

            if ($status === 'SHIPPING') {
                $byPayment = [];
                foreach ($rows as $order) {
                    $method = strtoupper(trim((string) $order->metode_pembayaran)) ?: 'LAINNYA';
                    $byPayment[$method][] = $order;
                }

                $paymentLabels = ['COD' => 'COD', 'PREPAID' => 'Prepaid', 'LAINNYA' => 'Metode lain'];
                $payGroups = [];
                foreach (array_unique(array_merge(['COD', 'PREPAID', 'LAINNYA'], array_keys($byPayment))) as $method) {
                    if (! isset($byPayment[$method])) {
                        continue;
                    }
                    $payGroups[$method] = $this->saldoGroup($method, collect($byPayment[$method]), $paymentLabels[$method] ?? $method);
                }

                $group['payGroups'] = $payGroups;
            }

            $groups[$status] = $group;
        }

        $totals = $this->saldoGroup('ALL', $activeOrders, 'Total');
        $showStore = $store === 'Semua Toko';

        $settlementRelease = 0.0;
        foreach (['SHIPPING', 'PROCESSED'] as $status) {
            if (isset($groups[$status])) {
                $settlementRelease += $groups[$status]['release'];
            }
        }

        return view('store-saldo', [
            'store' => $store,
            'storeRecord' => $storeRecord,
            'storeSlug' => $storeRecord?->slug,
            'storeRoutes' => $this->routesFor($storeRecord, $store),
            'groups' => $groups,
            'totals' => $totals,
            'settlementRelease' => $settlementRelease,
            'availableMonths' => $availableMonths,
            'activeMonthKey' => $activeMonthKey,
            'showStore' => $showStore,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
        ]);
    }

    private function renderSaldoCair(string $store, Request $request, ?Store $storeRecord = null)
    {
        $storeRecord = $storeRecord ?: $this->resolveStore($store);
        $monthFilter = trim((string) $request->query('month', ''));
        [$dateFrom, $dateTo] = $this->dateRange($request);

        $registeredStoreIds = Store::query()->pluck('id')->all();

        // Ambil semua pesanan aktif (non-MATCHED) agar alokasi iklan per hari & toko
        // terbagi proporsional ke seluruh pesanan hari tersebut, lalu ambil porsi pesanan Completed saja.
        $allActiveOrderQuery = Order::query()
            ->where('is_cancelled', false)
            ->whereRaw("UPPER(TRIM(COALESCE(status_marketplace, ''))) <> ?", ['MATCHED'])
            ->orderByDesc('waktu_pesanan')
            ->orderByDesc('id');

        if ($store === 'Semua Toko') {
            $allActiveOrderQuery->whereIn('store_id', $registeredStoreIds);
        } elseif ($storeRecord) {
            $this->applyStoreOrderFilter($allActiveOrderQuery, $storeRecord);
        } else {
            $allActiveOrderQuery->whereRaw('1 = 0');
        }

        $allActiveOrders = $this->filterOrdersByDateRange($allActiveOrderQuery->get(), $dateFrom, $dateTo);

        $adsQuery = AdRecord::query()->orderByDesc('date')->orderByDesc('id');
        if ($store === 'Semua Toko') {
            $adsQuery->whereIn('store_id', $registeredStoreIds);
        } elseif ($storeRecord) {
            $this->applyStoreAdFilter($adsQuery, $storeRecord);
        } else {
            $adsQuery->whereRaw('1 = 0');
        }
        $ads = $this->filterAdsByDateRange($adsQuery->get(), $dateFrom, $dateTo);

        // Kelompokkan iklan & seluruh pesanan aktif per (store_id, tanggal) untuk alokasi iklan per pesanan.
        $adsByStoreDay = [];
        foreach ($ads as $ad) {
            $storeKey = (int) ($ad->store_id ?? 0);
            $dayKey = Tanggal::key($ad->date);
            $adsByStoreDay[$storeKey.'|'.$dayKey] = ($adsByStoreDay[$storeKey.'|'.$dayKey] ?? 0.0) + (float) $ad->cost;
        }

        $activeByStoreDay = [];
        foreach ($allActiveOrders as $order) {
            $storeKey = (int) ($order->store_id ?? 0);
            $dayKey = Tanggal::key($order->waktu_pesanan);
            $activeByStoreDay[$storeKey.'|'.$dayKey][] = $order;
        }

        foreach ($activeByStoreDay as $groupKey => $groupOrders) {
            AdsAllocator::allocate(collect($groupOrders), (float) ($adsByStoreDay[$groupKey] ?? 0.0));
        }

        // Ambil hanya pesanan berstatus Completed (sudah cair).
        $orders = $allActiveOrders
            ->filter(fn ($order) => strtoupper(trim((string) $order->status_marketplace)) === 'COMPLETED')
            ->values();

        $buckets = [];
        foreach ($orders as $order) {
            $buckets[Rekap::monthKey(Tanggal::key($order->waktu_pesanan))][] = $order;
        }
        $buckets = Rekap::sortMonths($buckets);

        $availableMonths = array_keys($buckets);
        $activeMonthKey = isset($buckets[$monthFilter]) ? $monthFilter : ($availableMonths[0] ?? null);
        $activeOrders = $activeMonthKey ? collect($buckets[$activeMonthKey]) : collect();

        $byDay = [];
        foreach ($activeOrders as $order) {
            $dayKey = Tanggal::key($order->waktu_pesanan);
            $byDay[$dayKey][] = $order;
        }

        $days = [];
        foreach ($byDay as $dayKey => $dayOrders) {
            $dayCollection = collect($dayOrders);
            $dayGroup = $this->saldoGroup($dayKey, $dayCollection, Tanggal::label($dayKey));
            $dayGroup['ads'] = (float) $dayCollection->sum(fn ($o) => (float) ($o->allocated_ad ?? 0));
            $dayGroup['net'] = $dayGroup['omset'] - $dayGroup['ads'];
            $days[$dayKey] = $dayGroup;
        }
        $days = Rekap::sortGroups($days);

        $totals = $this->saldoGroup('ALL', $activeOrders, 'Total');
        $totals['ads'] = (float) $activeOrders->sum(fn ($o) => (float) ($o->allocated_ad ?? 0));
        $totals['net'] = $totals['omset'] - $totals['ads'];

        $allTotals = $this->saldoGroup('ALL', $orders, 'Total Semua Bulan');
        $allTotals['ads'] = (float) $orders->sum(fn ($o) => (float) ($o->allocated_ad ?? 0));
        $allTotals['net'] = $allTotals['omset'] - $allTotals['ads'];

        return view('store-saldo-cair', [
            'store' => $store,
            'storeRecord' => $storeRecord,
            'storeSlug' => $storeRecord?->slug,
            'storeRoutes' => $this->routesFor($storeRecord, $store),
            'days' => $days,
            'totals' => $totals,
            'allTotals' => $allTotals,
            'availableMonths' => $availableMonths,
            'activeMonthKey' => $activeMonthKey,
            'showStore' => $store === 'Semua Toko',
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
        ]);
    }

    private function resolveStore(string $store): ?Store
    {
        if (in_array($store, ['Pesanan Kilat', 'Semua Toko'], true)) {
            return null;
        }

        $id = Store::resolveId((int) auth()->id(), $store);

        return $id ? Store::query()->find($id) : null;
    }

    private function applyStoreOrderFilter(Builder $query, Store $store): void
    {
        $terms = $store->orderTerms();

        $query->where(function (Builder $q) use ($store, $terms) {
            $q->where('store_id', $store->id);

            if ($terms !== []) {
                $q->orWhere(function (Builder $sub) use ($terms) {
                    $sub->whereNull('store_id')
                        ->where(function (Builder $nameQuery) use ($terms) {
                            foreach ($terms as $term) {
                                $nameQuery->orWhere('nama_toko', 'like', '%'.$term.'%');
                            }
                        });
                });
            }
        });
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

    private function routesFor(?Store $store, string $storeName): array
    {
        if ($store) {
            return [
                'order' => 'stores.show.order',
                'iklan' => 'stores.show.iklan',
                'keuangan' => 'stores.show.keuangan',
                'saldo' => 'stores.show.saldo',
                'saldo_cair' => 'stores.show.saldo_cair',
                'params' => ['store' => $store->slug],
            ];
        }

        if ($storeName === 'Pesanan Kilat') {
            return [
                'order' => 'stores.quick',
                'iklan' => 'stores.quick',
                'keuangan' => 'stores.quick',
                'saldo' => 'stores.quick',
                'saldo_cair' => 'stores.quick',
                'params' => [],
            ];
        }

        return [
            'order' => 'stores.all.order',
            'iklan' => 'stores.all.iklan',
            'keuangan' => 'stores.all.keuangan',
            'saldo' => 'stores.all.saldo',
            'saldo_cair' => 'stores.all.saldo_cair',
            'params' => [],
        ];
    }

    private function saldoGroup(string $key, $orders, string $label): array
    {
        $orderNumbers = [];
        $pcs = 0.0;
        $gross = 0.0;
        $admin = 0.0;
        $release = 0.0;
        $hpp = 0.0;
        $omset = 0.0;

        foreach ($orders as $order) {
            $orderNo = trim((string) $order->nomor_pesanan);
            if ($orderNo !== '') {
                $orderNumbers[$orderNo] = true;
            }

            $pcs += (float) $order->isi;
            $gross += (float) $order->dana_kotor;
            $admin += (float) $order->admin;
            $release += (float) $order->pelepasan_dana;
            if (! $order->missing_hpp) {
                $hpp += (float) $order->hpp;
                $omset += (float) $order->omset;
            }
        }

        return [
            'key' => $key,
            'label' => $label,
            'orders' => $orders,
            'packages' => count($orderNumbers) ?: $orders->count(),
            'rows' => $orders->count(),
            'pcs' => $pcs,
            'gross' => $gross,
            'admin' => $admin,
            'release' => $release,
            'hpp' => $hpp,
            'omset' => $omset,
        ];
    }

    private function countDays(iterable $orders, iterable $ads): int
    {
        $dates = [];

        foreach ($orders as $order) {
            $key = Tanggal::key($order->waktu_pesanan);
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $key)) {
                $dates[$key] = true;
            }
        }

        foreach ($ads as $ad) {
            $key = Tanggal::key($ad->date);
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $key)) {
                $dates[$key] = true;
            }
        }

        return count($dates);
    }

    /**
     * @return array{0:string,1:string}
     */
    private function dateRange(Request $request): array
    {
        $dateFrom = trim((string) $request->query('date_from', ''));
        $dateTo = trim((string) $request->query('date_to', ''));
        $dateFrom = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom) === 1 ? $dateFrom : '';
        $dateTo = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo) === 1 ? $dateTo : '';

        return [$dateFrom, $dateTo];
    }

    private function filterOrdersByDateRange($orders, string $dateFrom, string $dateTo)
    {
        if ($dateFrom === '' && $dateTo === '') {
            return $orders;
        }

        return $orders->filter(function ($order) use ($dateFrom, $dateTo) {
            $key = Tanggal::key($order->waktu_pesanan);
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $key)) return false;
            if ($dateFrom !== '' && $key < $dateFrom) return false;
            if ($dateTo !== '' && $key > $dateTo) return false;
            return true;
        })->values();
    }

    private function filterAdsByDateRange($ads, string $dateFrom, string $dateTo)
    {
        if ($dateFrom === '' && $dateTo === '') {
            return $ads;
        }

        return $ads->filter(function ($ad) use ($dateFrom, $dateTo) {
            $key = Tanggal::key($ad->date);
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $key)) return false;
            if ($dateFrom !== '' && $key < $dateFrom) return false;
            if ($dateTo !== '' && $key > $dateTo) return false;
            return true;
        })->values();
    }
}
