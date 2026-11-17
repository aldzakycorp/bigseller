<?php

namespace App\Support;

class Rekap
{
    public static function metrics(iterable $orders, iterable $ads): array
    {
        $metrics = [
            'rows' => 0,
            'activeRows' => 0,
            'orderCount' => 0,
            'pcs' => 0.0,
            'gross' => 0.0,
            'admin' => 0.0,
            'release' => 0.0,
            'hpp' => 0.0,
            'omset' => 0.0,
            'ads' => 0.0,
            'adRows' => 0,
            'net' => 0.0,
            'cancelled' => 0,
            'missing' => 0,
        ];

        $orderNumbers = [];

        foreach ($orders as $order) {
            $metrics['rows']++;

            if ($order->is_cancelled) {
                $metrics['cancelled']++;
                continue;
            }

            $metrics['activeRows']++;

            if ($order->nomor_pesanan) {
                $orderNumbers[$order->nomor_pesanan] = true;
            }

            $metrics['pcs'] += (float) $order->isi;
            $metrics['gross'] += (float) $order->dana_kotor;
            $metrics['admin'] += (float) $order->admin;
            $metrics['release'] += (float) $order->pelepasan_dana;

            if ($order->missing_hpp) {
                $metrics['missing']++;
            } else {
                $metrics['hpp'] += (float) $order->hpp;
                $metrics['omset'] += (float) $order->omset;
            }
        }

        $metrics['orderCount'] = count($orderNumbers);

        foreach ($ads as $ad) {
            $metrics['ads'] += (float) $ad->cost;
            $metrics['adRows']++;
        }

        $metrics['net'] = $metrics['omset'] - $metrics['ads'];

        return $metrics;
    }

    public static function sortMonths(array $months): array
    {
        $dated = [];
        $others = [];

        foreach ($months as $key => $month) {
            if (preg_match('/^\d{4}-\d{2}$/', (string) $key)) {
                $dated[$key] = $month;
            } else {
                $others[$key] = $month;
            }
        }

        krsort($dated);
        uksort($others, fn ($a, $b) => strcasecmp((string) $a, (string) $b));

        if (isset($others['Tanpa Bulan'])) {
            $noMonth = $others['Tanpa Bulan'];
            unset($others['Tanpa Bulan']);
            $others['Tanpa Bulan'] = $noMonth;
        }

        return $dated + $others;
    }

    public static function monthKey(?string $dateKey): string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $dateKey)
            ? substr((string) $dateKey, 0, 7)
            : 'Tanpa Bulan';
    }

    public static function sortGroups(array $groups): array
    {
        $dated = [];
        $others = [];

        foreach ($groups as $key => $group) {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $key)) {
                $dated[$key] = $group;
            } else {
                $others[$key] = $group;
            }
        }

        krsort($dated);
        uksort($others, fn ($a, $b) => strcasecmp((string) $a, (string) $b));

        if (isset($others['Tanpa Tanggal'])) {
            $noDate = $others['Tanpa Tanggal'];
            unset($others['Tanpa Tanggal']);
            $others['Tanpa Tanggal'] = $noDate;
        }

        return $dated + $others;
    }
}
