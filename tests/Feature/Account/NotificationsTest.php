<?php

declare(strict_types=1);

use App\Actions\Orders\RefundOrder;
use App\Actions\Orders\TransitionOrder;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\AdminUser;
use App\Models\Order;
use App\Models\PaymentOption;
use App\Models\User;
use App\Notifications\OrderUpdate;
use App\Support\Money;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

describe('sending', function () {
    it('tells the customer when their order ships', function () {
        Notification::fake();
        $customer = User::factory()->create();
        $order = Order::factory()->forUser($customer)->paid()->create();

        app(TransitionOrder::class)->execute($order, OrderStatus::Shipped);

        Notification::assertSentTo($customer, OrderUpdate::class, fn (OrderUpdate $notification): bool => $notification->kind === 'shipped'
            && $notification->orderPublicId === $order->public_id);
    });

    it('tells the customer how much was refunded', function () {
        Notification::fake();
        $customer = User::factory()->create();
        $order = Order::factory()->forUser($customer)->paid()->create([
            'payment_option_id' => PaymentOption::factory()->bankTransfer()->create()->id,
            'total_cents' => 8000,
        ]);

        app(RefundOrder::class)->execute($order, Money::ofCents(2000));

        Notification::assertSentTo($customer, OrderUpdate::class, fn (OrderUpdate $notification): bool => $notification->kind === 'refunded'
            && str_contains($notification->body, '€20.00'));
    });

    it('has nobody to tell about a guest order', function () {
        Notification::fake();
        $order = Order::factory()->guest()->paid()->create();

        app(TransitionOrder::class)->execute($order, OrderStatus::Shipped);

        Notification::assertNothingSent();
    });

    it('puts a newly paid order in the admin panel bell', function () {
        $admin = AdminUser::factory()->superAdmin()->create();
        $order = Order::factory()->pendingPayment()->create();

        app(TransitionOrder::class)->execute($order, OrderStatus::Processing, PaymentStatus::Paid);

        expect($admin->notifications()->sole()->data['title'])->toBe("Order {$order->number} paid");
    });
});

describe('inbox', function () {
    beforeEach(function () {
        $this->customer = User::factory()->create();
        $this->order = Order::factory()->forUser($this->customer)->paid()->create();
        app(TransitionOrder::class)->execute($this->order, OrderStatus::Shipped);
        $this->notification = $this->customer->notifications()->sole();
    });

    it('lists the customer\'s notifications and shares the unread count', function () {
        $this->actingAs($this->customer)
            ->get(route('account.notifications.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Account/Notifications')
                ->where('inbox.total', 1)
                ->where('inbox.data.0.title', 'On its way')
                ->where('inbox.data.0.read', false)
                ->where('notifications.unread_count', 1)
            );
    });

    it('marks a notification read and opens its order', function () {
        $this->actingAs($this->customer)
            ->post(route('account.notifications.read', $this->notification->id))
            ->assertRedirect(route('account.orders.show', $this->order->public_id));

        expect($this->notification->fresh()->read_at)->not->toBeNull();
    });

    it('marks everything read at once', function () {
        $this->actingAs($this->customer)
            ->post(route('account.notifications.read-all'))
            ->assertRedirect();

        expect($this->customer->unreadNotifications()->count())->toBe(0);
    });

    it('does not let another customer read someone else\'s notification', function () {
        $this->actingAs(User::factory()->create())
            ->post(route('account.notifications.read', $this->notification->id))
            ->assertNotFound();

        expect($this->notification->fresh()->read_at)->toBeNull();
    });

    it('requires sign-in', function () {
        $this->get(route('account.notifications.index'))->assertRedirect(route('login'));
    });
});

it('shows the order history to its owner without staff notes', function () {
    $customer = User::factory()->create();
    $order = Order::factory()->forUser($customer)->paid()->create();
    app(TransitionOrder::class)->execute($order, OrderStatus::Shipped, note: 'Internal: courier pickup at 3pm');

    $this->actingAs($customer)
        ->get(route('account.orders.show', $order->public_id))
        ->assertInertia(fn (Assert $page) => $page
            ->has('timeline', 2)
            ->where('timeline.1.headline', 'Dispatched')
            ->missing('timeline.1.note')
        );
});
