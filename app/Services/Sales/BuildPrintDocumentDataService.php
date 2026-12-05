<?php

namespace App\Services\Sales;

use App\Models\Sales\Invoice;

class BuildPrintDocumentDataService
{
    public function __construct(private readonly InvoiceQueryService $invoices) {}

    public function forInvoice(Invoice $invoice): array
    {
        $invoice->load(['salesOrder', 'createdBy', 'items']);
        $paidAmount = $this->invoices->paidAmount($invoice->invoice_id);

        return [
            'invoice' => $invoice,
            'paidAmount' => $paidAmount,
            'remainingAmount' => max(0, (float) $invoice->grand_total - $paidAmount),
        ];
    }
}
