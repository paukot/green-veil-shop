<?php

declare(strict_types=1);

namespace App\Services\Documents;

use App\Models\Country;
use App\Models\Order;
use App\Models\Refund;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as RenderedPdf;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Invoices and credit notes as PDFs. The shop sends no email, so customers download them from
 * their order page and staff from the admin panel.
 *
 * Documents are rendered from the order's frozen snapshot (names, prices, VAT per line), so a
 * later catalogue change never alters an issued invoice.
 */
class OrderDocuments
{
    public function invoice(Order $order): RenderedPdf
    {
        abort_if($order->invoice_number === null, 404, 'This order has no invoice yet.');

        $order->loadMissing('items');

        return Pdf::loadView('pdf.invoice', [
            'order' => $order,
            'seller' => $this->seller(),
            'buyer' => $this->buyer($order),
        ])->setPaper('a4')->setOption('isFontSubsettingEnabled', true);
    }

    public function creditNote(Refund $refund): RenderedPdf
    {
        $order = $refund->order;

        return Pdf::loadView('pdf.credit-note', [
            'refund' => $refund,
            'order' => $order,
            'seller' => $this->seller(),
            'buyer' => $this->buyer($order),
        ])->setPaper('a4')->setOption('isFontSubsettingEnabled', true);
    }

    public function downloadInvoice(Order $order): StreamedResponse
    {
        return $this->stream($this->invoice($order), "{$order->invoice_number}.pdf");
    }

    public function downloadCreditNote(Refund $refund): StreamedResponse
    {
        return $this->stream($this->creditNote($refund), ($refund->credit_note_number ?? "credit-note-{$refund->id}").'.pdf');
    }

    /**
     * A streamed download works both as a route response and from a Filament action, where
     * Livewire can only pass a download on when it is streamed.
     */
    private function stream(RenderedPdf $pdf, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($pdf): void {
            echo $pdf->output();
        }, $filename, ['Content-Type' => 'application/pdf']);
    }

    /**
     * @return array{name: string, address: string, vat_number: string, email: string}
     */
    private function seller(): array
    {
        /** @var array{name: string, address: string, vat_number: string, email: string} */
        return config('shop.seller');
    }

    /**
     * @return array{name: string, email: string, lines: list<string>}
     */
    private function buyer(Order $order): array
    {
        $address = $order->billing_address ?: $order->shipping_address ?: [];

        return [
            'name' => $order->customer_name,
            'email' => $order->customer_email,
            'lines' => array_values(array_filter([
                $address['line1'] ?? null,
                $address['line2'] ?? null,
                trim(($address['postal_code'] ?? '').' '.($address['city'] ?? '')),
                Country::getNameByCode($address['country'] ?? null),
            ])),
        ];
    }
}
