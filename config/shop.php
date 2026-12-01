<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Store Currency & Locale
    |--------------------------------------------------------------------------
    |
    | Every amount is stored in this currency's minor unit (cents). The locale
    | drives how amounts are written out, both on the server and in the
    | storefront, which receives it as a shared prop.
    |
    */

    'currency' => env('SHOP_CURRENCY', 'EUR'),

    'locale' => env('SHOP_LOCALE', 'en_IE'),

];
