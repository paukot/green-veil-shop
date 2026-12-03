<?php

declare(strict_types=1);

use App\Enums\ReviewStatus;
use App\Models\AdminRole;
use App\Models\AdminUser;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/** A customer with a delivered order containing the product. */
function customerWhoReceived(Product $product, string $orderState = 'delivered'): User
{
    $customer = User::factory()->create();
    $order = Order::factory()->forUser($customer)->paid()->{$orderState}()->create();
    OrderItem::factory()->for($order)->forProduct($product)->create();

    return $customer;
}

function reviewPayload(array $overrides = []): array
{
    return [
        'rating' => 5,
        'title' => 'Lovely serum',
        'body' => 'Absorbs quickly and my skin feels calmer after a week.',
        ...$overrides,
    ];
}

beforeEach(function () {
    $this->product = Product::factory()->create();
});

it('lets a customer who received the product submit a review for moderation', function () {
    $customer = customerWhoReceived($this->product);

    $this->actingAs($customer)
        ->from(route('products.show', $this->product->slug))
        ->post(route('products.reviews.store', $this->product->slug), reviewPayload())
        ->assertRedirect(route('products.show', $this->product->slug))
        ->assertSessionHas('success');

    $review = Review::query()->sole();
    expect($review->status)->toBe(ReviewStatus::Pending)
        ->and($review->isVerifiedPurchase())->toBeTrue()
        ->and($review->user_id)->toBe($customer->id)
        ->and($this->product->fresh()->rating_count)->toBe(0);
});

it('alerts catalogue staff, but not order staff, that a review is waiting', function () {
    $catalogueAdmin = AdminUser::factory()->withRole(AdminRole::factory()->withCategories(['shop'])->create())->create();
    $orderAdmin = AdminUser::factory()->withRole(AdminRole::factory()->withCategories(['orders'])->create())->create();

    $this->actingAs(customerWhoReceived($this->product))
        ->post(route('products.reviews.store', $this->product->slug), reviewPayload(['rating' => 4]));

    expect($catalogueAdmin->notifications()->sole()->data['title'])->toBe('New 4★ review to moderate')
        ->and($orderAdmin->notifications()->count())->toBe(0);
});

it('refuses customers who have not received the product', function (string $orderState) {
    $customer = customerWhoReceived($this->product, $orderState);

    $this->actingAs($customer)
        ->post(route('products.reviews.store', $this->product->slug), reviewPayload())
        ->assertForbidden();

    expect(Review::query()->count())->toBe(0);
})->with(['still processing' => 'paid', 'shipped, not yet delivered' => 'shipped']);

it('refuses a customer who bought something else', function () {
    $customer = customerWhoReceived(Product::factory()->create());

    $this->actingAs($customer)
        ->post(route('products.reviews.store', $this->product->slug), reviewPayload())
        ->assertForbidden();
});

it('allows one review per product', function () {
    $customer = customerWhoReceived($this->product);
    Review::factory()->for($this->product)->for($customer)->create();

    $this->actingAs($customer)
        ->post(route('products.reviews.store', $this->product->slug), reviewPayload())
        ->assertSessionHasErrors(['body' => 'You have already reviewed this product.']);

    expect(Review::query()->count())->toBe(1);
});

it('validates the rating and text', function (array $payload, string $field) {
    $this->actingAs(customerWhoReceived($this->product))
        ->post(route('products.reviews.store', $this->product->slug), reviewPayload($payload))
        ->assertSessionHasErrors($field);
})->with([
    'no rating' => [['rating' => null], 'rating'],
    'six stars' => [['rating' => 6], 'rating'],
    'zero stars' => [['rating' => 0], 'rating'],
    'too short' => [['body' => 'Nice.'], 'body'],
    'title too long' => [['title' => str_repeat('a', 121)], 'title'],
]);

it('requires sign-in', function () {
    $this->post(route('products.reviews.store', $this->product->slug), reviewPayload())
        ->assertRedirect(route('login'));
});

describe('product page', function () {
    it('shows only published reviews, newest first, with the rating summary', function () {
        $older = Review::factory()->for($this->product)->approved()->rating(5)->create(['created_at' => now()->subDays(3)]);
        $newer = Review::factory()->for($this->product)->approved()->rating(3)->create(['created_at' => now()->subDay()]);
        Review::factory()->for($this->product)->rating(1)->create();
        Review::factory()->for($this->product)->rejected()->rating(1)->create();

        $this->get(route('products.show', $this->product->slug))
            ->assertInertia(fn (Assert $page) => $page
                ->has('reviews.data', 2)
                ->where('reviews.data.0.id', $newer->id)
                ->where('reviews.data.1.id', $older->id)
                ->where('product.rating_count', 2)
                ->missing('reviewSummary')
                ->loadDeferredProps('reviews', fn (Assert $reload) => $reload
                    ->where('reviewSummary.count', 2)
                    ->where('reviewSummary.average', 4)
                    ->where('reviewSummary.histogram', [5 => 1, 4 => 0, 3 => 1, 2 => 0, 1 => 0])
                )
            );
    });

    it('names reviewers by first name and initial only', function () {
        $author = User::factory()->create(['name' => 'Sophie Nowak']);
        Review::factory()->for($this->product)->for($author)->approved()->create();

        $this->get(route('products.show', $this->product->slug))
            ->assertInertia(fn (Assert $page) => $page->where('reviews.data.0.author', 'Sophie N.'));
    });

    it('tells the visitor whether they can review', function (Closure $visitor, string $state) {
        $user = $visitor($this->product);

        ($user ? $this->actingAs($user) : $this)
            ->get(route('products.show', $this->product->slug))
            ->assertInertia(fn (Assert $page) => $page
                ->missing('reviewState')
                ->loadDeferredProps('reviews', fn (Assert $reload) => $reload->where('reviewState.state', $state))
            );
    })->with([
        'guest' => [fn () => null, 'guest'],
        'never bought it' => [fn () => User::factory()->create(), 'not_purchased'],
        'received it' => [fn (Product $product) => customerWhoReceived($product), 'eligible'],
        'already reviewed' => [function (Product $product) {
            $customer = customerWhoReceived($product);
            Review::factory()->for($product)->for($customer)->create();

            return $customer;
        }, 'reviewed'],
    ]);
});

it('marks which delivered products the customer can still review on their order page', function () {
    $customer = User::factory()->create();
    $reviewed = Product::factory()->create();
    $order = Order::factory()->forUser($customer)->paid()->delivered()->create();
    OrderItem::factory()->for($order)->forProduct($this->product)->create();
    OrderItem::factory()->for($order)->forProduct($reviewed)->create();
    Review::factory()->for($reviewed)->for($customer)->approved()->create();

    $this->actingAs($customer)
        ->get(route('account.orders.show', $order->public_id))
        ->assertInertia(fn (Assert $page) => $page
            ->where("reviewStates.{$this->product->id}", 'can_review')
            ->where("reviewStates.{$reviewed->id}", 'approved')
        );
});
