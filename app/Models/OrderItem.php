<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\MoneyCast;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Database\Factories\OrderItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $order_id
 * @property int|null $product_id
 * @property int|null $product_variant_id
 * @property string $product_name
 * @property string|null $variant_name
 * @property string|null $sku
 * @property string|null $product_image
 * @property int $unit_price_cents
 * @property int $quantity
 * @property int $line_total_cents
 * @property int $discount_cents
 * @property int $tax_rate_bps
 * @property int $tax_cents
 * @property-read Money $unit_price
 * @property-read Money $line_total
 * @property-read Money $discount
 * @property-read Money $tax
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Order|null $order
 * @property-read Product|null $product
 * @property-read ProductVariant|null $variant
 */
#[Fillable([
    'order_id', 'product_id', 'product_variant_id', 'product_name', 'variant_name', 'sku',
    'product_image', 'unit_price_cents', 'quantity', 'line_total_cents',
    'discount_cents', 'tax_rate_bps', 'tax_cents',
])]
class OrderItem extends Model
{
    /** @use HasFactory<OrderItemFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'unit_price_cents' => 'integer',
            'quantity' => 'integer',
            'line_total_cents' => 'integer',
            'unit_price' => MoneyCast::class.':unit_price_cents',
            'line_total' => MoneyCast::class.':line_total_cents',
            'discount_cents' => 'integer',
            'tax_rate_bps' => 'integer',
            'tax_cents' => 'integer',
            'discount' => MoneyCast::class.':discount_cents',
            'tax' => MoneyCast::class.':tax_cents',
        ];
    }

    /** What the customer paid for the line: its total less its share of the order discount. */
    public function amountPaid(): Money
    {
        return $this->line_total->subtract($this->discount)->clampToZero();
    }

    /** The amount paid without VAT. */
    public function netAmount(): Money
    {
        return $this->amountPaid()->subtract($this->tax);
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return BelongsTo<ProductVariant, $this> */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    /** "Velvet Lipstick – 03 Rosewood", or just the product name for single-variant products. */
    public function displayName(): string
    {
        return $this->variant_name ? "{$this->product_name} – {$this->variant_name}" : $this->product_name;
    }
}
