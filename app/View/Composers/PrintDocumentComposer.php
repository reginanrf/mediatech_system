<?php

namespace App\View\Composers;

use App\Models\Sales\Quotation;
use App\Models\Sales\SalesOrder;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PrintDocumentComposer
{
    public const TYPES = [
        'print.quotations.show' => 'quotation',
        'print.sales-orders.show' => 'sales_order',
        'print.customer-pos.show' => 'customer_po',
        'print.supplier-pos.show' => 'supplier_po',
        'print.delivery-notes.show' => 'delivery_note',
        'print.receipts.show' => 'goods_receipt',
        'print.invoices.show' => 'invoice',
    ];

    public function compose(View $view): void
    {
        $type = self::TYPES[$view->name()];
        $settings = DB::table('company_document_settings')->where('is_active', true)
            ->whereIn('document_type', [$type, 'invoice'])
            ->orderByRaw('CASE WHEN document_type = ? THEN 0 ELSE 1 END', [$type])
            ->orderByDesc('setting_id')->first();

        $logo = $settings?->logo_path;
        $record = $view->getData()['quotation'] ?? $view->getData()['order'] ?? null;
        if ($record instanceof Quotation || $record instanceof SalesOrder) {
            $sum = BigDecimal::sum(0, ...$record->items->pluck('subtotal')->all());
            $expected = BigDecimal::of($record->subtotal)->minus($record->discount_amount)->plus($record->tax_amount)->plus($record->other_charges);
            $view->with('needsReconciliation', $record->items->isEmpty() || ! $sum->isEqualTo($record->subtotal) || ! $expected->isEqualTo($record->grand_total));
        }
        $view->with('companySettings', $settings)
            ->with('companyLogo', $logo && is_file(public_path($logo)) ? $logo : 'images/meditech-logo.jpg');
    }
}
