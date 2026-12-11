<?php

namespace App\Http\Controllers\Sales;

use App\Enums\SalesOrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Sales\CancelSalesOrderRequest;
use App\Models\Sales\SalesOrder;
use App\Services\Sales\CancelSalesOrderService;
use App\Support\Sales\SalesOrderFinancials;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Sales Order dibuat HANYA lewat konversi quotation Approved
 * (QuotationController@convert -> QuotationService::convertToSalesOrder), bukan dari halaman ini.
 */
class SalesOrderController extends Controller
{
    public function __construct(private readonly CancelSalesOrderService $cancellation) {}

    public function index(Request $request): View
    {
        $allowedPerPage = [10, 25, 50, 100];
        $perPage = (int) $request->input('per_page', 10);
        $perPage = in_array($perPage, $allowedPerPage, true) ? $perPage : 10;

        $query = SalesOrder::query()->with(['items.product', 'customerPurchaseOrder']);

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $like = '%'.addcslashes($search, '\\%_').'%';
            $query->where(function ($q) use ($like) {
                $q->where('so_number', 'like', $like)
                    ->orWhere('sold_to_name_snapshot', 'like', $like)
                    ->orWhere('reference_number', 'like', $like)
                    ->orWhereHas('customerPurchaseOrder', fn ($c) => $c->where('po_number', 'like', $like));
            });
        }

        if ($request->filled('status') && in_array($request->input('status'), SalesOrderStatus::values(), true)) {
            $query->where('status', $request->input('status'));
        }

        $orders = $query->latest('sales_order_id')->paginate($perPage)->withQueryString();

        // Tombol "Batalkan" hanya petunjuk UI; backend memeriksa ulang di CancelSalesOrderService.
        $actor = $request->user();
        $cancelable = $orders->getCollection()->mapWithKeys(
            fn (SalesOrder $o) => [$o->sales_order_id => $this->cancellation->canShowCancel($o, $actor)]
        );
        $cancelHints = $orders->getCollection()->mapWithKeys(
            fn (SalesOrder $o) => [$o->sales_order_id => $this->cancellation->unavailableReason($o, $actor)]
        );

        if ($request->ajax()) {
            return view('sales.sales-orders._results', [
                'orders' => $orders,
                'cancelable' => $cancelable,
                'cancelHints' => $cancelHints,
            ]);
        }

        return view('sales.sales-orders.index', [
            'orders' => $orders,
            'cancelable' => $cancelable,
            'cancelHints' => $cancelHints,
            'statuses' => SalesOrderStatus::values(),
            'perPage' => $perPage,
        ]);
    }

    /** Detail tampil sebagai modal (fragmen HTML). Akses langsung non-AJAX dialihkan ke daftar. */
    public function show(Request $request, SalesOrder $salesOrder): View|RedirectResponse
    {
        if (! $request->ajax()) {
            return redirect()->route('sales-orders.index');
        }

        $salesOrder->load(['items.product', 'creator', 'canceller', 'quotation', 'customerPurchaseOrder']);

        $history = DB::table('transaction_status_history')
            ->where('entity_name', 'SALES_ORDERS')
            ->where('entity_id', (string) $salesOrder->sales_order_id)
            ->orderBy('changed_at')
            ->get();

        // Delivery Note = goods_issues milik SO ini (hanya baca; pembuatannya milik modul Warehouse).
        // Tampilan pelanggan tidak memuat data supplier/gudang/biaya.
        $deliveryNotes = DB::table('goods_issues')
            ->where('sales_order_id', $salesOrder->sales_order_id)
            ->whereNull('deleted_at')
            ->orderBy('created_at')
            ->get(['goods_issue_number', 'status', 'created_at', 'posted_at']);

        // Nilai penjualan/modal/profit hanya untuk pemegang izin profit.read dan bila tidak dibatalkan.
        $financials = $request->user()->can('profit.read') ? SalesOrderFinancials::summarize($salesOrder) : null;

        return view('sales.sales-orders._modal_detail', [
            'order' => $salesOrder,
            'deliveryNotes' => $deliveryNotes,
            'financials' => $financials,
            'history' => $history,
            'blockedReason' => $this->cancellation->blockedReason($salesOrder),
            'canCancel' => $this->cancellation->canShowCancel($salesOrder, $request->user()),
        ]);
    }

    public function cancel(CancelSalesOrderRequest $request, SalesOrder $salesOrder): JsonResponse
    {
        $order = $this->cancellation->handle($salesOrder, $request->user(), $request->validated('reason'));

        return response()->json(['message' => 'Sales Order '.$order->so_number.' dibatalkan.']);
    }

    public function print(SalesOrder $salesOrder): View
    {
        $salesOrder->load(['items', 'quotation', 'customerPurchaseOrder']);

        // Hanya memakai kolom snapshot pada SO (Pedoman §7), bukan master Customer/Product.
        return view('print.sales-orders.show', ['order' => $salesOrder]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $query = SalesOrder::query()->with('customerPurchaseOrder');

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $like = '%'.addcslashes($search, '\\%_').'%';
            $query->where(function ($q) use ($like) {
                $q->where('so_number', 'like', $like)
                    ->orWhere('sold_to_name_snapshot', 'like', $like)
                    ->orWhere('reference_number', 'like', $like)
                    ->orWhereHas('customerPurchaseOrder', fn ($c) => $c->where('po_number', 'like', $like));
            });
        }

        if ($request->filled('status') && in_array($request->input('status'), SalesOrderStatus::values(), true)) {
            $query->where('status', $request->input('status'));
        }

        $orders = $query->latest('sales_order_id')->get();

        return response()->streamDownload(function () use ($orders) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Nomor SO', 'Customer', 'Nomor PO', 'Referensi', 'Status', 'Grand Total']);

            foreach ($orders as $order) {
                fputcsv($handle, [
                    $order->so_number,
                    $order->sold_to_name_snapshot,
                    $order->customerPurchaseOrder?->po_number ?? '-',
                    $order->reference_number ?? '-',
                    $order->status instanceof SalesOrderStatus ? $order->status->value : ($order->status ?? '-'),
                    $order->grand_total ?? '0.00',
                ]);
            }

            fclose($handle);
        }, 'sales-orders-'.now()->format('Ymd-His').'.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    public function exportPdf(Request $request): View
    {
        $query = SalesOrder::query()->with(['items.product', 'customerPurchaseOrder']);

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $like = '%'.addcslashes($search, '\\%_').'%';
            $query->where(function ($q) use ($like) {
                $q->where('so_number', 'like', $like)
                    ->orWhere('sold_to_name_snapshot', 'like', $like)
                    ->orWhere('reference_number', 'like', $like);
            });
        }

        if ($request->filled('status') && in_array($request->input('status'), SalesOrderStatus::values(), true)) {
            $query->where('status', $request->input('status'));
        }

        return view('print.sales-orders.index', ['orders' => $query->latest('sales_order_id')->get()]);
    }
}
