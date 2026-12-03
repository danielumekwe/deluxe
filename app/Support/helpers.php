<?php

use App\Models\Setting;

if (! function_exists('money')) {
    function money(float|int|string|null $amount): string
    {
        $amount = (float) $amount;
        $symbol = Setting::get('currency_symbol', '$');

        return ($amount < 0 ? '-' : '').$symbol.number_format(abs($amount), 2);
    }
}
