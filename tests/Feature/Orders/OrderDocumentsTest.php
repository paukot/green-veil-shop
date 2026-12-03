<?php

declare(strict_types=1);

use App\Actions\Orders\RefundOrder;
use App\Actions\Orders\TransitionOrder;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentOption;
use App\Models\User;
use App\Support\Money;

function markPaid(Order $order): Order
{
    app(TransitionOrder::class)->execute($order, OrderStatus::Processing, PaymentStatus::Paid);

    return $order->refresh();
}

describe('numbering', function () {
    it('issues invoice numbers in sequence, once an order is paid', function () {
        $year = now()->format('Y');
        $first = Order::factory()->pendingPayment()->create();
        $second = Order::factory()->pendingPayment()->create();

        expect($first->invoice_number)->toBeNull();

        markPaid($first);
        markPaid($second);

        expect($first->invoice_number)->toBe("GV-INV-{$year}-000001")
            ->and($first->invoiced_at)->not->toBeNull()
            ->and($second->invoice_number)->toBe("GV-INV-{$year}-000002");
    });

    it('keeps the invoice number when the paid order changes again', function () {
        $order = markPaid(Order::factory()->pendingPayment()->create());
        $number = $order->invoice_number;

        app(TransitionOrder::class)->execute($order, OrderStatus::Shipped);

        expect($order->fresh()->invoice_number)->toBe($number);
    });

    it('gives each refund a credit note whose VAT adds up to the invoice VAT', function () {
        $order = Order::factory()->paid()->create([
            'payment_option_id' => PaymentOption::factory()->bankTransfer()->create()->id,
            'total_cents' => 10000,
            'tax_cents' => 1870,
            'tax_rate_bps' => 2300,
        ]);

        app(RefundOrder::class)->execute($order, Money::ofCents(3333));
        app(RefundOrder::class)->execute($order, Money::ofCents(6667));

        $refunds = $order->refunds()->get();
        expect($refunds->pluck('credit_note_number')->all())->toBe([
            'GV-CN-'.now()->format('Y').'-000001',
            'GV-CN-'.now()->format('Y').'-000002',
        ]);
        expect($refunds->first()->tax_cents)->toBe(623)
            ->and((int) $refunds->sum('tax_cents'))->toBe(1870);
    });
});

describe('downloads', function () {
    beforeEach(function () {
        $this->customer = User::factory()->create();
        $this->order = markPaid(Order::factory()->forUser($this->customer)->pendingPayment()->create());
        OrderItem::factory()->for($this->order)->create();
    });

    it('lets the owner download the invoice as a PDF', function () {
        $this->actingAs($this->customer)
            ->get(route('orders.invoice', $this->order->public_id))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertDownload("{$this->order->invoice_number}.pdf");
    });

    it('keeps another customer away from the invoice', function () {
        $this->actingAs(User::factory()->create())
            ->get(route('orders.invoice', $this->order->public_id))
            ->assertForbidden();
    });

    it('has no invoice for an unpaid order', function () {
        $unpaid = Order::factory()->forUser($this->customer)->pendingPayment()->create();

        $this->actingAs($this->customer)
            ->get(route('orders.invoice', $unpaid->public_id))
            ->assertNotFound();
    });

    it('serves a credit note only through the order it belongs to', function () {
        $refund = $this->order->refunds()->create(['amount_cents' => 500, 'currency' => 'EUR', 'credit_note_number' => 'GV-CN-TEST-1']);
        $otherOrder = Order::factory()->forUser($this->customer)->paid()->create();

        $this->actingAs($this->customer)
            ->get(route('orders.credit-note', ['order' => $this->order->public_id, 'refund' => $refund->id]))
            ->assertOk()
            ->assertDownload('GV-CN-TEST-1.pdf');

        $this->actingAs($this->customer)
            ->get(route('orders.credit-note', ['order' => $otherOrder->public_id, 'refund' => $refund->id]))
            ->assertNotFound();
    });
});
