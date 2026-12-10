<?php

declare(strict_types=1);

use App\Models\Product;

/*
 * In a real browser, because the behaviour depends on it: a number input hands the Vue side a
 * number once a shopper types in it, and a string while it is left alone.
 */

beforeEach(function () {
    Product::factory()->price(10.00)->create(['name' => 'Chamomile Lip Balm']);
    Product::factory()->price(40.00)->create(['name' => 'Rosehip Renewal Serum']);
    Product::factory()->price(90.00)->create(['name' => 'Midnight Recovery Cream']);
});

it('keeps only the products inside the price range a shopper types', function (string $min, string $max, array $shown, array $hidden) {
    $page = visit(route('products.index'))
        ->click(buttonNamed('Price (€)'))
        ->fill(fieldLabelled('Minimum price'), $min)
        ->fill(fieldLabelled('Maximum price'), $max)
        ->click(buttonNamed('Apply filters'));

    foreach (['min_price' => $min, 'max_price' => $max] as $parameter => $value) {
        $value === ''
            ? $page->assertQueryStringMissing($parameter)
            : $page->assertQueryStringHas($parameter, $value);
    }

    foreach ($hidden as $name) {
        $page->assertDontSee($name);
    }

    foreach ($shown as $name) {
        $page->assertSee($name);
    }

    $page->assertNoJavaScriptErrors();
})->with([
    'minimum only' => ['20', '', ['Rosehip Renewal Serum', 'Midnight Recovery Cream'], ['Chamomile Lip Balm']],
    'maximum only' => ['', '60', ['Chamomile Lip Balm', 'Rosehip Renewal Serum'], ['Midnight Recovery Cream']],
    'both' => ['20', '60', ['Rosehip Renewal Serum'], ['Chamomile Lip Balm', 'Midnight Recovery Cream']],
]);

it('drops the price filter when the shopper empties both fields', function () {
    visit(route('products.index', ['min_price' => 20, 'max_price' => 60]))
        ->assertDontSee('Chamomile Lip Balm')
        ->fill(fieldLabelled('Minimum price'), '')
        ->fill(fieldLabelled('Maximum price'), '')
        ->click(buttonNamed('Apply filters'))
        ->assertQueryStringMissing('min_price')
        ->assertQueryStringMissing('max_price')
        ->assertSee('Chamomile Lip Balm')
        ->assertSee('Midnight Recovery Cream')
        ->assertNoJavaScriptErrors();
});
