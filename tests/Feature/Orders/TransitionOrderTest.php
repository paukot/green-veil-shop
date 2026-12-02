<?php

declare(strict_types=1);

use App\Actions\Orders\TransitionOrder;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Events\OrderCancelled;
use App\Events\OrderDelivered;
use App\Events\OrderPaid;
use App\Events\OrderShipped;
use App\Exceptions\InvalidOrderTransition;
use App\Models\AdminUser;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\Event;

describe('allowed transitions', function () {
    it('moves the order, records the change and announces it', function (OrderStatus $from, OrderStatus $to, PaymentStatus $payment, ?string $event) {
        Event::fake();
        $order = Order::factory()->create(['status' => $from, 'payment_status' => $payment]);

        $transition = app(TransitionOrder::class)->execute($order, $to, note: 'Checked by test');

        expect($order->fresh()->status)->toBe($to);
        expect($transition)
            ->from_status->toBe($from)
            ->to_status->toBe($to)
            ->note->toBe('Checked by test');

        if ($event !== null) {
            Event::assertDispatched($event, fn ($dispatched) => $dispatched->order->is($order));
        }
    })->with([
        'paid order starts processing' => [OrderStatus::PendingPayment, OrderStatus::Processing, PaymentStatus::Paid, null],
        'processing order ships' => [OrderStatus::Processing, OrderStatus::Shipped, PaymentStatus::Paid, OrderShipped::class],
        'shipped order is delivered' => [OrderStatus::Shipped, OrderStatus::Delivered, PaymentStatus::Paid, OrderDelivered::class],
        'unpaid order is cancelled' => [OrderStatus::PendingPayment, OrderStatus::Cancelled, PaymentStatus::Unpaid, OrderCancelled::class],
        'delivered order is refunded' => [OrderStatus::Delivered, OrderStatus::Refunded, PaymentStatus::Refunded, null],
    ]);

    it('changes both statuses in one history row', function () {
        Event::fake();
        $order = Order::factory()->pendingPayment()->create();

        app(TransitionOrder::class)->execute($order, OrderStatus::Processing, PaymentStatus::Paid, attributes: ['paid_at' => now()]);

        $order->refresh();
        expect($order->paid_at)->not->toBeNull();
        expect($order->transitions()->get()->last())
            ->from_payment_status->toBe(PaymentStatus::Unpaid)
            ->to_payment_status->toBe(PaymentStatus::Paid)
            ->headline()->toBe('Payment confirmed');
        Event::assertDispatched(OrderPaid::class);
    });
});

describe('forbidden transitions', function () {
    it('refuses an order status move the current status does not allow', function (OrderStatus $from, OrderStatus $to) {
        $order = Order::factory()->create(['status' => $from]);
        $historyBefore = $order->transitions()->count();

        expect(fn () => app(TransitionOrder::class)->execute($order, $to))
            ->toThrow(InvalidOrderTransition::class);

        expect($order->fresh()->status)->toBe($from);
        expect($order->transitions()->count())->toBe($historyBefore);
    })->with([
        'delivered back to processing' => [OrderStatus::Delivered, OrderStatus::Processing],
        'shipped order cancelled' => [OrderStatus::Shipped, OrderStatus::Cancelled],
        'refunded order shipped' => [OrderStatus::Refunded, OrderStatus::Shipped],
        'unpaid order skipping to delivered' => [OrderStatus::PendingPayment, OrderStatus::Delivered],
        'cancelled order revived' => [OrderStatus::Cancelled, OrderStatus::Processing],
    ]);

    it('refuses to mark a refunded payment paid again', function () {
        $order = Order::factory()->create(['status' => OrderStatus::Refunded, 'payment_status' => PaymentStatus::Refunded]);

        expect(fn () => app(TransitionOrder::class)->execute($order, paymentStatus: PaymentStatus::Paid))
            ->toThrow(InvalidOrderTransition::class);
    });

    it('checks against the stored status, not a stale copy', function () {
        $order = Order::factory()->create(['status' => OrderStatus::Processing]);
        $staleCopy = Order::query()->findOrFail($order->id);

        app(TransitionOrder::class)->execute($order, OrderStatus::Shipped);
        app(TransitionOrder::class)->execute($order, OrderStatus::Delivered);

        // The stale copy still says "processing", which could ship; the database says delivered.
        expect(fn () => app(TransitionOrder::class)->execute($staleCopy, OrderStatus::Shipped))
            ->toThrow(InvalidOrderTransition::class);
    });
});

it('records nothing when neither status changes', function () {
    $order = Order::factory()->paid()->create();
    $historyBefore = $order->transitions()->count();

    $transition = app(TransitionOrder::class)->execute($order, OrderStatus::Processing, PaymentStatus::Paid);

    expect($transition)->toBeNull();
    expect($order->transitions()->count())->toBe($historyBefore);
});

it('records who made the change', function () {
    $order = Order::factory()->paid()->create();
    $admin = AdminUser::factory()->superAdmin()->create();

    $transition = app(TransitionOrder::class)->execute($order, OrderStatus::Shipped, actor: $admin);

    expect($transition->actor)->toBeInstanceOf(AdminUser::class);
    expect($transition->actor_type)->toBe('admin_user');
    expect($transition->actorLabel())->toBe("{$admin->name} (staff)");
});

it('attributes changes made during a customer request to that customer', function () {
    $customer = User::factory()->create();
    $order = Order::factory()->forUser($customer)->pendingPayment()->create();
    $this->actingAs($customer);

    $transition = app(TransitionOrder::class)->execute($order, OrderStatus::Cancelled);

    expect($transition->actor?->is($customer))->toBeTrue();
});
