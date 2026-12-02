<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Refund;
use App\Services\Documents\OrderDocuments;
use App\Services\GuestOrderSession;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Invoice and credit note downloads for whoever may see the order: its account owner, or the
 * guest whose session placed it.
 */
class OrderDocumentController extends Controller
{
    public function __construct(
        protected OrderDocuments $documents,
        protected GuestOrderSession $guestOrderSession,
    ) {}

    public function invoice(Request $request, Order $order): Response
    {
        abort_unless($this->guestOrderSession->canView($order, $request->user()), 403);

        return $this->documents->downloadInvoice($order);
    }

    public function creditNote(Request $request, Order $order, Refund $refund): Response
    {
        abort_unless($this->guestOrderSession->canView($order, $request->user()), 403);

        return $this->documents->downloadCreditNote($refund);
    }
}
