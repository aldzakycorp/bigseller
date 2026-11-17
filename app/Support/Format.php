<?php

namespace App\Support;

class Format
{
    public static function rupiah($value, string $dash = '-'): string
    {
        if ($value === null || $value === '') {
            return $dash;
        }

        if (! is_numeric($value)) {
            return $dash;
        }

        return 'Rp '.number_format(round((float) $value), 0, ',', '.');
    }

    public static function number($value): string
    {
        return number_format((float) $value, 0, ',', '.');
    }
}
