<?php

namespace App\Support;

use Carbon\Carbon;

class Tanggal
{
    public static function key(?string $value): string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return 'Tanpa Tanggal';
        }

        if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $value, $m)) {
            $day = (int) $m[1];
            $month = (int) $m[2];
            $year = (int) $m[3];

            if (checkdate($month, $day, $year)) {
                return sprintf('%04d-%02d-%02d', $year, $month, $day);
            }
        }

        if (preg_match('/^(\d{1,2})\s+([A-Za-z]+)\s+(\d{4})(?:\s+.*)?$/', $value, $m)) {
            $monthMap = [
                'jan' => 1, 'feb' => 2, 'mar' => 3, 'apr' => 4, 'mei' => 5, 'may' => 5,
                'jun' => 6, 'jul' => 7, 'agu' => 8, 'ags' => 8, 'aug' => 8,
                'sep' => 9, 'okt' => 10, 'oct' => 10, 'nov' => 11, 'des' => 12, 'dec' => 12,
            ];

            $month = $monthMap[strtolower(substr($m[2], 0, 3))] ?? null;
            $day = (int) $m[1];
            $year = (int) $m[3];

            if ($month !== null && checkdate($month, $day, $year)) {
                return sprintf('%04d-%02d-%02d', $year, $month, $day);
            }
        }

        if (preg_match('/^\d{5}(\.\d+)?$/', $value)) {
            try {
                return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float) $value)->format('Y-m-d');
            } catch (\Throwable) {
                // Lanjut ke parser tanggal biasa.
            }
        }

        if (preg_match('/\d/', $value)) {
            try {
                return Carbon::parse($value)->toDateString();
            } catch (\Throwable) {
                // Biarkan nilai asli (mis. "Oktober") jika tidak bisa diparse.
            }
        }

        return $value;
    }

    public static function label(string $key): string
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $key, $m)) {
            $months = [
                1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
                7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
            ];

            $month = $months[(int) $m[2]] ?? $m[2];

            return (int) $m[3].' '.$month.' '.$m[1];
        }

        return $key;
    }

    public static function timeLabel(?string $value): string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return '-';
        }

        if (preg_match('/(\d{1,2}):(\d{2})/', $value, $m)) {
            $hour = (int) $m[1];
            $minute = (int) $m[2];

            if ($hour >= 0 && $hour <= 23 && $minute >= 0 && $minute <= 59) {
                return sprintf('%02d:%02d', $hour, $minute);
            }
        }

        try {
            return Carbon::parse($value)->format('H:i');
        } catch (\Throwable) {
            return '-';
        }
    }

    public static function monthLabel(string $key): string
    {
        if (preg_match('/^(\d{4})-(\d{2})$/', $key, $m)) {
            $months = [
                1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
                7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
            ];

            return ($months[(int) $m[2]] ?? $m[2]).' '.$m[1];
        }

        return $key;
    }
}
