<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Refund;
use App\Services\Documents\OrderDocuments;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Invoice and credit note downloads for whoever may see the order: its account owner, or the
 * guest whose session placed it.
 */
class OrderDocumentController extends Controller
{
    public function __construct(protected OrderDocuments $documents) {}

    public function invoice(Order $order): Response
    {
        Gate::authorize('view', $order);

        return $this->documents->downloadInvoice($order);
    }

    public function creditNote(Order $order, Refund $refund): Response
    {
        Gate::authorize('view', $order);

        return $this->documents->downloadCreditNote($refund);
    }
}
