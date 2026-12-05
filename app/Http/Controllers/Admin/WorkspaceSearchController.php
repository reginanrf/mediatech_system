<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Finance\Payment;
use App\Models\Sales\CustomerPurchaseOrder;
use App\Models\Sales\Invoice;
use App\Models\Sales\Quotation;
use App\Models\Sales\SalesOrder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WorkspaceSearchController extends Controller
{
    public function __invoke(Request $request): View
    {
        $term = $request->validate(['q' => ['required', 'string', 'max:120']])['q'];
        $results = [];
        foreach ([
            ['quotations.read', Quotation::class, 'quotation_number', 'bill_to_name_snapshot', 'quotations.index', 'Quotation'],
            ['customer_pos.read', CustomerPurchaseOrder::class, 'po_number', 'po_number', 'customer-pos.index', 'Customer PO'],
            ['sales_orders.read', SalesOrder::class, 'so_number', 'sold_to_name_snapshot', 'sales-orders.index', 'Sales Order'],
            ['invoices.read', Invoice::class, 'invoice_number', 'bill_to_snapshot', 'invoices.index', 'Invoice'],
            ['payments.read', Payment::class, 'payment_number', 'reference_number', 'payments.index', 'Payment'],
        ] as [$permission, $model, $number, $description, $route, $label]) {
            if (! $request->user()->can($permission)) {
                continue;
            }
            $pattern = '%'.addcslashes($term, '\\%_').'%';
            $rows = $model::query()->where(fn ($q) => $q->where($number, 'like', $pattern)->orWhere($description, 'like', $pattern))
                ->orderByDesc($number)->limit(20)->get();
            foreach ($rows as $row) {
                $results[] = ['label' => $label, 'number' => $row->$number, 'url' => route($route, ['search' => $row->$number])];
            }
        }

        return view('admin.search', compact('results', 'term'));
    }
}
