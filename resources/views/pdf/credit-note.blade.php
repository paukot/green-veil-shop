@extends('pdf.layout')

@section('title', "Credit note {$refund->credit_note_number}")

@section('heading')
    <div class="title">Credit note</div>
    <div><strong>{{ $refund->credit_note_number }}</strong></div>
    <div class="muted">Issued {{ $refund->created_at?->format('j M Y') }}</div>
@endsection

@section('meta')
    <div class="label">Credits</div>
    <div>Invoice {{ $order->invoice_number ?? '—' }}</div>
    <div class="muted">Order {{ $order->number }}</div>
    <div class="muted">Reason: {{ $refund->reasonLabel() }}</div>
@endsection

@section('content')
    <table class="lines">
        <thead>
            <tr>
                <th>Description</th>
                <th class="num">Net</th>
                <th class="num">VAT {{ $order->formattedTaxRate() }}</th>
                <th class="num">Total</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Refund for order {{ $order->number }}</td>
                <td class="num">−{{ $refund->amount->subtract($refund->tax)->format() }}</td>
                <td class="num">−{{ $refund->tax->format() }}</td>
                <td class="num">−{{ $refund->amount->format() }}</td>
            </tr>
        </tbody>
    </table>

    <table class="totals">
        <tr class="grand">
            <td>Total refunded</td>
            <td class="num">{{ $refund->amount->format() }}</td>
        </tr>
    </table>
@endsection
