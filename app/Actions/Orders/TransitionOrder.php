<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Events\OrderCancelled;
use App\Events\OrderDelivered;
use App\Events\OrderPaid;
use App\Events\OrderPlaced;
use App\Events\OrderShipped;
use App\Events\PaymentFailed;
use App\Exceptions\InvalidOrderTransition;
use App\Models\Order;
use App\Models\OrderStatusTransition;
use App\Services\DocumentNumbers;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * The only place an order's `status` or `payment_status` changes.
 *
 * It locks the order row, checks the change against the enums' allowed transitions, writes it
 * together with any other columns the caller passes, appends a row to the order's history,
 * and dispatches the matching domain event once the transaction commits.
 */
final class TransitionOrder
{
    public function __construct(
        protected DocumentNumbers $documentNumbers,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes  Other columns written in the same update (paid_at, Stripe ids, refunded_cents).
     * @param  Model|null  $actor  Who made the change. Defaults to the signed-in customer; pass the admin from the panel. Null means the system.
     * @return OrderStatusTransition|null The history row, or null when neither status changed.
     *
     * @throws InvalidOrderTransition
     */
    public function execute(
        Order $order,
        ?OrderStatus $status = null,
        ?PaymentStatus $paymentStatus = null,
        ?string $note = null,
        array $attributes = [],
        ?Model $actor = null,
    ): ?OrderStatusTransition {
        return DB::transaction(function () use ($order, $status, $paymentStatus, $note, $attributes, $actor): ?OrderStatusTransition {
            $this->lockAndRefresh($order);

            $fromStatus = $order->status;
            $fromPaymentStatus = $order->payment_status;
            $toStatus = $status ?? $fromStatus;
            $toPaymentStatus = $paymentStatus ?? $fromPaymentStatus;

            if ($toStatus !== $fromStatus && ! $fromStatus->canTransitionTo($toStatus)) {
                throw InvalidOrderTransition::forStatus($order, $fromStatus, $toStatus);
            }

            if ($toPaymentStatus !== $fromPaymentStatus && ! $fromPaymentStatus->canTransitionTo($toPaymentStatus)) {
                throw InvalidOrderTransition::forPaymentStatus($order, $fromPaymentStatus, $toPaymentStatus);
            }

            // An invoice is issued the moment money is captured, inside this transaction, so
            // its number is never skipped or used twice.
            if ($toPaymentStatus === PaymentStatus::Paid && $order->invoice_number === null) {
                $attributes['invoice_number'] = $this->documentNumbers->next(DocumentNumbers::INVOICE);
                $attributes['invoiced_at'] = now();
            }

            $order->fill([
                ...$attributes,
                'status' => $toStatus,
                'payment_status' => $toPaymentStatus,
            ])->save();

            if ($toStatus === $fromStatus && $toPaymentStatus === $fromPaymentStatus) {
                return null;
            }

            $transition = $this->record($order, $fromStatus, $fromPaymentStatus, $note, $actor);

            $this->dispatchEvents($order, $transition);

            return $transition;
        });
    }

    /**
     * Start the history of a newly created order and announce it.
     */
    public function recordPlacement(Order $order, ?Model $actor = null): OrderStatusTransition
    {
        $transition = $this->record($order, null, null, null, $actor);

        OrderPlaced::dispatch($order);

        return $transition;
    }

    /**
     * Reload the order's columns under a row lock, so the check runs against committed state.
     *
     * Callers often hold the lock already; taking it again in the same transaction is free.
     */
    private function lockAndRefresh(Order $order): void
    {
        /** @var Order $locked */
        $locked = Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();

        $order->setRawAttributes($locked->getAttributes(), true);
    }

    private function record(Order $order, ?OrderStatus $fromStatus, ?PaymentStatus $fromPaymentStatus, ?string $note, ?Model $actor): OrderStatusTransition
    {
        $actor ??= Auth::guard('web')->user();

        /** @var OrderStatusTransition $transition */
        $transition = $order->transitions()->create([
            'from_status' => $fromStatus,
            'to_status' => $order->status,
            'from_payment_status' => $fromPaymentStatus,
            'to_payment_status' => $order->payment_status,
            'actor_type' => $actor instanceof Model ? $actor->getMorphClass() : null,
            'actor_id' => $actor instanceof Model ? $actor->getKey() : null,
            'note' => $note !== null ? mb_substr($note, 0, 500) : null,
        ]);

        return $transition;
    }

    private function dispatchEvents(Order $order, OrderStatusTransition $transition): void
    {
        if ($transition->paymentStatusChanged()) {
            match ($transition->to_payment_status) {
                PaymentStatus::Paid => OrderPaid::dispatch($order),
                PaymentStatus::Failed => PaymentFailed::dispatch($order),
                default => null,
            };
        }

        if ($transition->statusChanged()) {
            match ($transition->to_status) {
                OrderStatus::Shipped => OrderShipped::dispatch($order),
                OrderStatus::Delivered => OrderDelivered::dispatch($order),
                OrderStatus::Cancelled => OrderCancelled::dispatch($order),
                default => null,
            };
        }
    }
}
