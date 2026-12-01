@extends('pdf.layout')

@section('title', "Invoice {$order->invoice_number}")

@section('heading')
    <div class="title">Invoice</div>
    <div><strong>{{ $order->invoice_number }}</strong></div>
    <div class="muted">Issued {{ ($order->invoiced_at ?? $order->paid_at)?->format('j M Y') }}</div>
@endsection

@section('meta')
    <div class="label">Order</div>
    <div>{{ $order->number }}, placed {{ $order->placed_at?->format('j M Y') }}</div>
    <div class="muted">Shipped to {{ \App\Models\Country::getNameByCode($order->shipping_country) }}</div>
    <div class="muted">VAT rate {{ $order->formattedTaxRate() }}</div>
@endsection

@section('content')
    <table class="lines">
        <thead>
            <tr>
                <th>Item</th>
                <th class="num">Qty</th>
                <th class="num">Unit price</th>
                <th class="num">Discount</th>
                <th class="num">Net</th>
                <th class="num">VAT</th>
                <th class="num">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>
                        {{ $item->product_name }}
                        @if ($item->variant_name)
                            <div class="muted">{{ $item->variant_name }}</div>
                        @endif
                        @if ($item->sku)
                            <div class="muted">{{ $item->sku }}</div>
                        @endif
                    </td>
                    <td class="num">{{ $item->quantity }}</td>
                    <td class="num">{{ $item->unit_price->format() }}</td>
                    <td class="num">{{ $item->discount->isPositive() ? '−'.$item->discount->format() : '—' }}</td>
                    <td class="num">{{ $item->netAmount()->format() }}</td>
                    <td class="num">{{ $item->tax->format() }}</td>
                    <td class="num">{{ $item->amountPaid()->format() }}</td>
                </tr>
            @endforeach
            <tr>
                <td>Delivery</td>
                <td class="num">1</td>
                <td class="num">{{ $order->shipping->format() }}</td>
                <td class="num">—</td>
                <td class="num">{{ $order->shipping->subtract($order->shipping_tax)->format() }}</td>
                <td class="num">{{ $order->shipping_tax->format() }}</td>
                <td class="num">{{ $order->shipping->format() }}</td>
            </tr>
        </tbody>
    </table>

    <table class="totals">
        <tr>
            <td>Total without VAT</td>
            <td class="num">{{ $order->total->subtract($order->tax)->format() }}</td>
        </tr>
        <tr>
            <td>VAT {{ $order->formattedTaxRate() }}</td>
            <td class="num">{{ $order->tax->format() }}</td>
        </tr>
        <tr class="grand">
            <td>Total paid</td>
            <td class="num">{{ $order->total->format() }}</td>
        </tr>
    </table>
@endsection
