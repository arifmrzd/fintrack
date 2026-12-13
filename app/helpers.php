<?php

use Illuminate\Support\Carbon;

if (! function_exists('rupiah')) {
    /** Format an amount as Indonesian Rupiah, e.g. Rp1.500.000 (cents only when present). */
    function rupiah(float|int|string|null $amount): string
    {
        $amount = round((float) $amount, 2);
        $decimals = fmod(abs($amount), 1) >= 0.005 ? 2 : 0;

        return ($amount < 0 ? '-' : '').'Rp'.number_format(abs($amount), $decimals, ',', '.');
    }
}

if (! function_exists('format_date')) {
    /** Format a date as DD/MM/YYYY. */
    function format_date(DateTimeInterface|string|null $date): string
    {
        return $date ? Carbon::parse($date)->format('d/m/Y') : '';
    }
}

if (! function_exists('percent')) {
    /** Format a percentage the Indonesian way (27,5%), or N/A when there is no value. */
    function percent(?float $value): string
    {
        if ($value === null) {
            return 'N/A';
        }

        return rtrim(rtrim(number_format($value, 1, ',', '.'), '0'), ',').'%';
    }
}
