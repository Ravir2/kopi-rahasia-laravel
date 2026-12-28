<?php

namespace App\Support;

use Carbon\CarbonInterface;

class Format
{
    public static function rupiah(float|int|string|null $amount): string
    {
        $value = (float) ($amount ?? 0);

        return 'Rp '.number_format($value, 0, ',', '.');
    }

    public static function dateTime(?CarbonInterface $date): string
    {
        if (! $date) {
            return '-';
        }

        return $date->timezone(config('app.timezone', 'Asia/Jakarta'))->translatedFormat('d M Y, H:i');
    }

    public static function date(?CarbonInterface $date): string
    {
        if (! $date) {
            return '-';
        }

        return $date->timezone(config('app.timezone', 'Asia/Jakarta'))->translatedFormat('d M Y');
    }
}
