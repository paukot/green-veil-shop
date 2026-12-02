<?php

declare(strict_types=1);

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

    /*
    |--------------------------------------------------------------------------
    | VAT
    |--------------------------------------------------------------------------
    |
    | Catalogue prices include VAT. Each order is taxed at its shipping
    | country's rate (countries.vat_rate_bps); before an address is known the
    | storefront shows the home country's rate.
    |
    */

    'home_country' => env('SHOP_HOME_COUNTRY', 'IE'),

    /*
    |--------------------------------------------------------------------------
    | Seller details on invoices and credit notes
    |--------------------------------------------------------------------------
    |
    | A fictional company for the demo. Replace these before issuing real
    | documents.
    |
    */

    'seller' => [
        'name' => env('SHOP_SELLER_NAME', 'Green Veil Beauty Ltd (demo)'),
        'address' => env('SHOP_SELLER_ADDRESS', '1 Example Street, Dublin D01 X000, Ireland'),
        'vat_number' => env('SHOP_SELLER_VAT_NUMBER', 'IE0000000XX'),
        'email' => env('SHOP_SELLER_EMAIL', 'hello@example.com'),
    ],

];
