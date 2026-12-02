<?php

declare(strict_types=1);

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;

/**
 * Every (from, to) pair of a status enum, with whether the move is allowed according to a
 * table written out by hand below. The table is the spec: changing allowedTransitions()
 * without changing it here fails, so a new path through the lifecycle is always deliberate.
 *
 * @param  class-string<BackedEnum>  $enum
 * @param  array<string, list<string>>  $allowed
 * @return array<string, array{BackedEnum, BackedEnum, bool}>
 */
function transitionMatrix(string $enum, array $allowed): array
{
    $cases = [];

    foreach ($enum::cases() as $from) {
        foreach ($enum::cases() as $to) {
            $isAllowed = in_array($to->value, $allowed[$from->value], true);
            $cases[sprintf('%s → %s %s', $from->value, $to->value, $isAllowed ? 'allowed' : 'refused')] = [$from, $to, $isAllowed];
        }
    }

    return $cases;
}

it('lets an order move only along its lifecycle', function (OrderStatus $from, OrderStatus $to, bool $allowed) {
    expect($from->canTransitionTo($to))->toBe($allowed);
})->with(transitionMatrix(OrderStatus::class, [
    'pending_payment' => ['processing', 'cancelled'],
    'processing' => ['shipped', 'cancelled', 'refunded'],
    'shipped' => ['delivered', 'refunded'],
    'delivered' => ['refunded'],
    // Money that arrives after an order expired is recorded as paid, then given back.
    'cancelled' => ['refunded'],
    'refunded' => [],
]));

it('lets a payment move only along its lifecycle', function (PaymentStatus $from, PaymentStatus $to, bool $allowed) {
    expect($from->canTransitionTo($to))->toBe($allowed);
})->with(transitionMatrix(PaymentStatus::class, [
    'unpaid' => ['paid', 'failed', 'expired'],
    // A shopper may retry after a decline, and Stripe may still confirm a session after expiry.
    'failed' => ['paid', 'expired'],
    'expired' => ['paid'],
    'paid' => ['partially_refunded', 'refunded'],
    'partially_refunded' => ['refunded'],
    'refunded' => [],
]));
