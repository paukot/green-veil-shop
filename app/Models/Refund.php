<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\MoneyCast;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Database\Factories\RefundFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $order_id
 * @property int|null $payment_id
 * @property int $amount_cents
 * @property-read Money $amount
 * @property int $tax_cents
 * @property-read Money $tax
 * @property string|null $credit_note_number
 * @property string $currency
 * @property string|null $reason
 * @property string|null $provider_refund_id
 * @property int|null $admin_user_id
 * @property bool $restocked
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Order $order
 * @property-read Payment|null $payment
 * @property-read AdminUser|null $adminUser
 */
#[Fillable([
    'order_id', 'payment_id', 'amount_cents', 'tax_cents', 'currency', 'credit_note_number', 'reason',
    'provider_refund_id', 'admin_user_id', 'restocked',
])]
class Refund extends Model
{
    /** @use HasFactory<RefundFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'amount' => MoneyCast::class.':amount_cents',
            'tax_cents' => 'integer',
            'tax' => MoneyCast::class.':tax_cents',
            'restocked' => 'boolean',
        ];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<Payment, $this> */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    /** @return BelongsTo<AdminUser, $this> */
    public function adminUser(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class);
    }

    /** A readable label for the Stripe-style reason code. */
    public function reasonLabel(): string
    {
        return match ($this->reason) {
            'requested_by_customer' => 'Customer requested',
            'duplicate' => 'Duplicate payment',
            'fraudulent' => 'Fraudulent',
            null, '' => 'Not given',
            default => ucfirst(str_replace('_', ' ', $this->reason)),
        };
    }
}
