<?php

namespace App\Support;

use Illuminate\Support\Collection;

class AdsAllocator
{
    /**
     * Alokasikan biaya iklan harian ke baris pesanan berdasarkan qty.
     *
     * Dasar atribusi hanya pesanan aktif dengan dana kotor > 0. Selisih
     * pembulatan diberikan ke baris terakhir agar total selalu sama.
     */
    public static function allocate(Collection $orders, float $totalAds): void
    {
        $target = max(0, (int) round($totalAds));
        $eligible = [];

        foreach ($orders as $order) {
            $order->allocated_ad = 0;

            if ($order->is_cancelled) {
                continue;
            }

            if ((float) $order->dana_kotor <= 0) {
                continue;
            }

            if ((float) $order->isi <= 0) {
                continue;
            }

            $eligible[] = $order;
        }

        $units = array_sum(array_map(fn ($order) => (float) $order->isi, $eligible));

        if ($units <= 0 || $target <= 0) {
            return;
        }

        $assigned = 0;
        $lastIndex = count($eligible) - 1;

        foreach ($eligible as $index => $order) {
            if ($index === $lastIndex) {
                $allocation = $target - $assigned;
            } else {
                $allocation = (int) floor($target * ((float) $order->isi) / $units);
                $assigned += $allocation;
            }

            $order->allocated_ad = $allocation;
        }
    }
}
