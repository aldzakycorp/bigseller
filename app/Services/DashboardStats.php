<?php

namespace App\Services;

use App\Models\AdRecord;
use App\Models\Order;
use App\Models\Store;
use App\Support\Rekap;
use App\Support\Tanggal;
use Carbon\Carbon;

class DashboardStats
{
    public function compute(?Store $filterStore = null, string $monthFilter = 'ALL', string $dateFrom = '', string $dateTo = ''): array
    {
        $stores = Store::query()->orderBy('sort_order')->orderBy('id')->get();

        $storeStats = [];
        foreach ($stores as $store) {
            $storeStats[$store->name] = $this->emptyStore();
        }

        $totals = [
            'gross' => 0.0,
            'admin' => 0.0,
            'release' => 0.0,
            'hpp' => 0.0,
            'profit' => 0.0,
            'pcs' => 0.0,
            'activeRows' => 0,
            'cancelledRows' => 0,
            'missingHppRows' => 0,
            'adsSpend' => 0.0,
            'adsRows' => 0,
        ];

        $uniqueOrders = [];
        $byModel = [];
        $bySize = [];

        $applyMonthFilter = $monthFilter !== 'ALL' && preg_match('/^\d{4}-\d{2}$/', $monthFilter);
        $applyDateFilter = $dateFrom !== '' || $dateTo !== '';

        foreach (Order::query()->cursor() as $row) {
            $store = $this->matchOrderStore($stores, $row);
            if (! $store) {
                continue;
            }

            $group = $store->name;

            if (! isset($storeStats[$group])) {
                $storeStats[$group] = $this->emptyStore();
            }

            $matchesFilter = $filterStore === null || $store->id === $filterStore->id;

            $dateKey = Tanggal::key($row->waktu_pesanan);
            $matchesMonth = ! $applyMonthFilter
                || Rekap::monthKey($dateKey) === $monthFilter;
            $matchesDate = ! $applyDateFilter || $this->matchesDateRange($dateKey, $dateFrom, $dateTo);
            $matchesPeriod = $matchesMonth && $matchesDate;

            if ($row->is_cancelled) {
                if ($matchesFilter && $matchesPeriod) {
                    $totals['cancelledRows']++;
                }

                continue;
            }

            if ($matchesPeriod) {
                $storeStats[$group]['gross'] += (float) $row->dana_kotor;
                $storeStats[$group]['release'] += (float) $row->pelepasan_dana;
                $storeStats[$group]['pcs'] += (float) $row->isi;

                if ($row->nomor_pesanan) {
                    $storeStats[$group]['orders'][$row->nomor_pesanan] = true;
                }

                if (! $row->missing_hpp) {
                    $storeStats[$group]['hpp'] += (float) $row->hpp;
                    $storeStats[$group]['omset'] += (float) $row->omset;
                }
            }

            if (! $matchesFilter || ! $matchesPeriod) {
                continue;
            }

            $totals['activeRows']++;
            if ($row->nomor_pesanan) {
                $uniqueOrders[$row->nomor_pesanan] = true;
            }

            $totals['gross'] += (float) $row->dana_kotor;
            $totals['admin'] += (float) $row->admin;
            $totals['release'] += (float) $row->pelepasan_dana;
            $totals['pcs'] += (float) $row->isi;

            if ($row->missing_hpp) {
                $totals['missingHppRows']++;
            } else {
                $totals['hpp'] += (float) $row->hpp;
                $totals['profit'] += (float) $row->omset;
            }

            $modelKey = $row->fix_model ?: 'Belum Terdeteksi';
            if (! isset($byModel[$modelKey])) {
                $byModel[$modelKey] = ['release' => 0.0, 'hpp' => 0.0, 'profit' => 0.0, 'pcs' => 0.0];
            }
            $byModel[$modelKey]['release'] += (float) $row->pelepasan_dana;
            $byModel[$modelKey]['hpp'] += (float) ($row->hpp ?? 0);
            $byModel[$modelKey]['profit'] += (float) ($row->omset ?? 0);
            $byModel[$modelKey]['pcs'] += (float) $row->isi;

            $sizeKey = $row->size ?: 'Tanpa Size';
            $bySize[$sizeKey] = ($bySize[$sizeKey] ?? 0) + (float) $row->isi;
        }

        foreach (AdRecord::query()->cursor() as $ad) {
            $store = $this->matchAdStore($stores, $ad);
            if (! $store) {
                continue;
            }

            $group = $store->name;

            if (! isset($storeStats[$group])) {
                $storeStats[$group] = $this->emptyStore();
            }

            $matchesFilter = $filterStore === null || $store->id === $filterStore->id;
            $adDateKey = Tanggal::key($ad->date);
            $matchesMonth = ! $applyMonthFilter
                || Rekap::monthKey($adDateKey) === $monthFilter;
            $matchesDate = ! $applyDateFilter || $this->matchesDateRange($adDateKey, $dateFrom, $dateTo);
            $matchesPeriod = $matchesMonth && $matchesDate;

            if ($matchesPeriod) {
                $storeStats[$group]['ads'] += (float) $ad->cost;
            }

            if ($matchesFilter && $matchesPeriod) {
                $totals['adsSpend'] += (float) $ad->cost;
                $totals['adsRows']++;
            }
        }

        foreach ($storeStats as $key => $stat) {
            $storeStats[$key]['orders'] = count($stat['orders']);
            $storeStats[$key]['netAfterAds'] = $stat['omset'] - $stat['ads'];
            $storeStats[$key]['saldoRekening'] = $stat['release'] - $stat['ads'];
            $storeStats[$key]['roas'] = $stat['ads'] > 0 ? $stat['gross'] / $stat['ads'] : null;
        }

        $totals['uniqueOrders'] = count($uniqueOrders);
        $totals['netAfterAds'] = $totals['profit'] - $totals['adsSpend'];
        $totals['saldoRekening'] = $totals['release'] - $totals['adsSpend'];
        $totals['adminPct'] = $totals['gross'] > 0 ? ($totals['admin'] / $totals['gross']) * 100 : 0.0;
        $totals['marginPct'] = $totals['release'] > 0 ? ($totals['profit'] / $totals['release']) * 100 : 0.0;
        $totals['netMarginPct'] = $totals['release'] > 0 ? ($totals['netAfterAds'] / $totals['release']) * 100 : 0.0;
        $totals['matchedPct'] = $totals['activeRows'] > 0
            ? (($totals['activeRows'] - $totals['missingHppRows']) / $totals['activeRows']) * 100
            : 100.0;
        $totals['roas'] = $totals['adsSpend'] > 0 ? $totals['gross'] / $totals['adsSpend'] : 0.0;

        return [
            'totals' => $totals,
            'storeStats' => $storeStats,
            'byModel' => $byModel,
            'bySize' => $bySize,
        ];
    }

    public function compareMonth(?Store $filterStore, string $monthFilter): ?array
    {
        if (preg_match('/^(\d{4})-(\d{2})$/', $monthFilter, $match) !== 1) {
            return null;
        }

        $year = (int) $match[1];
        $month = (int) $match[2];

        if ($month < 1 || $month > 12) {
            return null;
        }

        $currentStart = Carbon::create($year, $month, 1);
        $today = Carbon::today();

        $currentCutoff = $currentStart->isSameMonth($today)
            ? min($today->day, $currentStart->daysInMonth)
            : $currentStart->daysInMonth;

        $previousStart = $currentStart->copy()->subMonthNoOverflow();
        $previousCutoff = min($currentCutoff, $previousStart->daysInMonth);
        $currentKey = $currentStart->format('Y-m');
        $previousKey = $previousStart->format('Y-m');

        $current = $this->emptyComparison();
        $previous = $this->emptyComparison();
        $stores = Store::query()->orderBy('sort_order')->orderBy('id')->get();

        foreach (Order::query()->cursor() as $row) {
            $store = $this->matchOrderStore($stores, $row);

            if (! $store || ($filterStore && $store->id !== $filterStore->id)) {
                continue;
            }

            if ($row->is_cancelled) {
                continue;
            }

            $dateKey = Tanggal::key($row->waktu_pesanan);

            if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $dateKey, $date) !== 1) {
                continue;
            }

            $period = $date[1].'-'.$date[2];
            $day = (int) $date[3];
            $target = null;

            if ($period === $currentKey && $day <= $currentCutoff) {
                $target = &$current;
            } elseif ($period === $previousKey && $day <= $previousCutoff) {
                $target = &$previous;
            }

            if ($target === null) {
                unset($target);

                continue;
            }

            $target['gross'] += (float) $row->dana_kotor;
            $target['admin'] += (float) $row->admin;
            $target['release'] += (float) $row->pelepasan_dana;

            if (! $row->missing_hpp) {
                $target['hpp'] += (float) $row->hpp;
                $target['profit'] += (float) $row->omset;
            }

            unset($target);
        }

        foreach (AdRecord::query()->cursor() as $ad) {
            $store = $this->matchAdStore($stores, $ad);

            if (! $store || ($filterStore && $store->id !== $filterStore->id)) {
                continue;
            }

            $dateKey = Tanggal::key($ad->date);

            if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $dateKey, $date) !== 1) {
                continue;
            }

            $period = $date[1].'-'.$date[2];
            $day = (int) $date[3];

            if ($period === $currentKey && $day <= $currentCutoff) {
                $current['adsSpend'] += (float) $ad->cost;
            } elseif ($period === $previousKey && $day <= $previousCutoff) {
                $previous['adsSpend'] += (float) $ad->cost;
            }
        }

        $current['netAfterAds'] = $current['profit'] - $current['adsSpend'];
        $previous['netAfterAds'] = $previous['profit'] - $previous['adsSpend'];
        $current['saldoRekening'] = $current['release'] - $current['adsSpend'];
        $previous['saldoRekening'] = $previous['release'] - $previous['adsSpend'];

        $metrics = [];

        foreach (array_keys($current) as $key) {
            $metrics[$key] = $this->comparisonMetric($current[$key], $previous[$key]);
        }

        $months = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];
        $currentRange = ($currentCutoff > 1 ? '1-'.$currentCutoff : '1').' '.$months[$month].' '.$year;
        $previousRange = ($previousCutoff > 1 ? '1-'.$previousCutoff : '1').' '.$months[(int) $previousStart->month].' '.(int) $previousStart->year;

        return [
            'current' => $current,
            'previous' => $previous,
            'metrics' => $metrics,
            'range_label' => $currentRange.' vs '.$previousRange,
        ];
    }

    private function emptyComparison(): array
    {
        return [
            'gross' => 0.0,
            'admin' => 0.0,
            'release' => 0.0,
            'hpp' => 0.0,
            'profit' => 0.0,
            'adsSpend' => 0.0,
            'netAfterAds' => 0.0,
            'saldoRekening' => 0.0,
        ];
    }

    private function comparisonMetric(float $current, float $previous): array
    {
        $delta = $previous == 0.0
            ? ($current == 0.0 ? 0.0 : ($current > 0 ? 100.0 : -100.0))
            : (($current - $previous) / abs($previous)) * 100;

        return [
            'current' => $current,
            'previous' => $previous,
            'delta' => round($delta, 1),
        ];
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

    private function matchesDateRange(string $dateKey, string $dateFrom, string $dateTo): bool
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateKey)) {
            return false;
        }

        if ($dateFrom !== '' && $dateKey < $dateFrom) {
            return false;
        }

        if ($dateTo !== '' && $dateKey > $dateTo) {
            return false;
        }

        return true;
    }

    private function emptyStore(): array
    {
        return [
            'gross' => 0.0,
            'release' => 0.0,
            'hpp' => 0.0,
            'omset' => 0.0,
            'ads' => 0.0,
            'pcs' => 0.0,
            'orders' => [],
            'netAfterAds' => 0.0,
            'roas' => null,
        ];
    }
}
