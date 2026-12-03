<?php

declare(strict_types=1);

use App\Actions\Checkout\CheckoutData;
use App\Actions\Checkout\PlaceOrder;
use App\Models\Country;
use App\Models\DeliveryOption;
use App\Models\Order;
use App\Models\PaymentOption;
use App\Models\Product;
use App\Services\Cache\StorefrontCache;
use Illuminate\Http\Request;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Place a guest order for the given bag, shipped to a country.
 *
 * @param  array<int, int>  $bag  variant id => quantity
 */
function placeOrderShippedTo(string $country, array $bag, DeliveryOption $delivery): Order
{
    $request = Request::create('/checkout', 'POST');
    $request->setLaravelSession(app('session.store'));
    $request->session()->put('cart', $bag);

    $address = ['line1' => '1 Test Street', 'city' => 'Testville', 'postal_code' => '12345', 'country' => $country];

    return app(PlaceOrder::class)->execute($request, new CheckoutData(
        customerName: 'Vera Tax',
        customerEmail: 'vera@example.test',
        customerPhone: null,
        deliveryOptionId: $delivery->id,
        paymentOptionId: PaymentOption::factory()->cod()->create()->id,
        shippingAddress: $address,
        billingAddress: $address,
    ));
}

beforeEach(function () {
    $this->serum = Product::factory()->price(61.50)->inStock(10)->create();
    $this->balm = Product::factory()->price(24.60)->inStock(10)->create();
    $this->bag = [defaultVariant($this->serum)->id => 1, defaultVariant($this->balm)->id => 2];
    $this->delivery = DeliveryOption::factory()->price(4.92)->withoutThreshold()->create();
});

it('taxes an order at its shipping country\'s rate and keeps the VAT per line', function (string $country, int $rateBps) {
    $order = placeOrderShippedTo($country, $this->bag, $this->delivery);

    expect($order)
        ->shipping_country->toBe($country)
        ->tax_rate_bps->toBe($rateBps)
        ->total_cents->toBe(6150 + 4920 + 492);

    // The order's VAT is exactly its lines' VAT plus delivery's.
    expect($order->tax_cents)->toBe((int) $order->items()->sum('tax_cents') + $order->shipping_tax_cents);
    expect($order->items()->pluck('tax_rate_bps')->unique()->all())->toBe([$rateBps]);
})->with([
    'Ireland 23 %' => ['IE', 2300],
    'Germany 19 %' => ['DE', 1900],
    'United Kingdom, zero-rated export' => ['GB', 0],
]);

it('works out Irish VAT on round numbers to the cent', function () {
    $order = placeOrderShippedTo('IE', $this->bag, $this->delivery);

    // €61.50 → €11.50, €49.20 → €9.20, delivery €4.92 → €0.92
    expect($order->tax_cents)->toBe(1150 + 920 + 92);
    expect($order->shipping_tax_cents)->toBe(92);
});

it('follows a rate change made in the admin', function () {
    Country::query()->where('code', 'IE')->update(['vat_rate_bps' => 1350]);
    StorefrontCache::flush();

    expect(placeOrderShippedTo('IE', $this->bag, $this->delivery)->tax_rate_bps)->toBe(1350);
});

it('gives checkout the VAT for every destination it can ship to', function () {
    $this->withSession(['cart' => $this->bag])
        ->get(route('checkout.show'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('vat.rates.IE', 2300)
            ->where('vat.rates.DE', 1900)
            ->where('vat.goods_tax.IE.cents', 1150 + 920)
            ->where('vat.goods_tax.GB.cents', 0)
        );
});
