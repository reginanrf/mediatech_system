<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Http\Requests\Sales\CreateSalesOrderFromCustomerPoRequest;
use App\Http\Requests\Sales\StoreCustomerPurchaseOrderRequest;
use App\Models\Sales\CustomerPurchaseOrder;
use App\Models\Sales\Quotation;
use App\Services\Sales\CustomerPurchaseOrderService;
use App\Support\ReportCsv;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CustomerPurchaseOrderController extends Controller
{
    public function __construct(private readonly CustomerPurchaseOrderService $service) {}

    public function index(Request $request): View|StreamedResponse
    {
        $perPage = (int) $request->input('per_page', 10);
        $perPage = in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 10;

        $query = CustomerPurchaseOrder::query()->with(['quotation', 'salesOrder', 'creator']);

        if ($request->filled('search')) {
            $like = '%'.addcslashes(trim((string) $request->input('search')), '\\%_').'%';
            $query->where(function ($q) use ($like) {
                $q->where('po_number', 'like', $like)
                    ->orWhereHas('quotation', fn ($qq) => $qq->withTrashed()
                        ->where('quotation_number', 'like', $like)
                        ->orWhere('bill_to_name_snapshot', 'like', $like));
            });
        }

        if ($request->boolean('export')) {
            Gate::authorize('customer_pos.export');

            return ReportCsv::download('customer-po.csv', ['Customer PO', 'Quotation', 'Customer', 'Diterima', 'Sales Order'], $query->latest('customer_po_id')->lazy()->map(fn ($po) => [$po->po_number, $po->quotation?->quotation_number, $po->quotation?->bill_to_name_snapshot, $po->received_date?->toDateString(), $po->salesOrder?->so_number]));
        }
        $orders = $query->latest('customer_po_id')->paginate($perPage)->withQueryString();

        if ($request->ajax()) {
            return view('sales.customer-pos._results', ['pos' => $orders]);
        }

        return view('sales.customer-pos.index', ['pos' => $orders, 'perPage' => $perPage]);
    }

    public function show(CustomerPurchaseOrder $customerPo): View
    {
        $customerPo->load(['quotation', 'salesOrder', 'creator']);

        return view('sales.customer-pos.show', compact('customerPo'));
    }

    public function print(CustomerPurchaseOrder $customerPo): View
    {
        $customerPo->load(['quotation', 'salesOrder', 'creator']);
        $hasAttachment = $customerPo->attachment_path && Storage::disk(CustomerPurchaseOrderService::DISK)->exists($customerPo->attachment_path);

        return view('print.customer-pos.show', compact('customerPo', 'hasAttachment'));
    }

    public function create(): View
    {
        // Quotation Approved aktif yang belum punya SO (kandidat registrasi PO).
        $eligible = Quotation::query()
            ->where('status', 'Approved')
            ->whereDoesntHave('salesOrder')
            ->orderByDesc('quotation_id')
            ->get(['quotation_id', 'quotation_number', 'bill_to_name_snapshot']);

        return view('sales.customer-pos.create', compact('eligible'));
    }

    public function salesOrderForm(CustomerPurchaseOrder $customerPo): View
    {
        abort_unless($customerPo->quotation?->status === 'Approved' && ! $customerPo->quotation->trashed() && ! $customerPo->salesOrder()->exists(), 409);

        return view('sales.customer-pos.sales-order', compact('customerPo'));
    }

    public function store(StoreCustomerPurchaseOrderRequest $request): JsonResponse|RedirectResponse
    {
        $cpo = $this->service->register($request->validated(), $request->file('attachment'), $request->user());

        $message = 'Customer PO '.$cpo->po_number.' berhasil diregistrasi.';

        return $request->expectsJson() ? response()->json(['message' => $message], 201)
            : redirect()->route('customer-pos.index')->with('success', $message);
    }

    public function createSalesOrder(CreateSalesOrderFromCustomerPoRequest $request, CustomerPurchaseOrder $customerPo): JsonResponse|RedirectResponse
    {
        $order = $this->service->createSalesOrder($customerPo, $request->validated(), $request->user());

        $message = 'Sales Order '.$order->so_number.' berhasil dibuat.';
        $order->loadMissing('items');
        if ($order->items->contains(fn ($i) => $i->product_id === null && $i->item_kind_snapshot === 'Barang')) {
            $message .= ' Barang manual perlu dipetakan ke produk Inventory sebelum Goods Issue.';
        }

        return $request->expectsJson() ? response()->json(['message' => $message])
            : redirect()->route('sales-orders.index')->with('success', $message);
    }

    /** Lampiran dibaca dari disk privat dan hanya untuk pengguna ber-izin customer_pos.read. */
    public function attachment(CustomerPurchaseOrder $customerPo): StreamedResponse
    {
        abort_unless(Storage::disk(CustomerPurchaseOrderService::DISK)->exists($customerPo->attachment_path), 404);

        return Storage::disk(CustomerPurchaseOrderService::DISK)->response(
            $customerPo->attachment_path,
            $customerPo->attachment_original_name,
            ['Content-Type' => $customerPo->attachment_mime]
        );
    }
}
