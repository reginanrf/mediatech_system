<?php

namespace App\Http\Controllers\Inventory;

use App\Enums\GoodsReceiptStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StoreGoodsReceiptRequest;
use App\Models\Inventory\GoodsReceipt;
use App\Models\Inventory\Product;
use App\Models\Inventory\Warehouse;
use App\Services\Inventory\ReceiveGoodsService;
use App\Support\ReportCsv;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WarehouseDocumentController extends Controller
{
    public function receipts(Request $request): View|StreamedResponse
    {
        $receipts = DB::table('goods_receipts as r')->join('goods_receipt_items as i', 'i.receipt_id', '=', 'r.receipt_id')
            ->leftJoin('supplier_purchase_order_items as l', 'l.id', '=', 'i.supplier_po_item_id')
            ->leftJoin('supplier_purchase_orders as p', 'p.id', '=', 'l.supplier_po_id')
            ->join('products as product', 'product.product_id', '=', 'i.product_id')
            ->join('warehouses as w', 'w.warehouse_id', '=', 'r.warehouse_id')
            ->whereNull('r.deleted_at')
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%'.$request->string('search').'%';
                $q->where(fn ($q) => $q->where('r.receipt_number', 'like', $term)->orWhere('product.product_name', 'like', $term)->orWhere('p.supplier_name', 'like', $term));
            })->orderByDesc('r.receipt_id')
            ->select(['i.receipt_item_id', DB::raw('EXISTS (SELECT 1 FROM stock_movements m WHERE m.receipt_item_id = i.receipt_item_id) AS stocked'), 'r.receipt_id', 'r.receipt_number', 'r.receipt_date', 'r.status', 'p.supplier_name', 'p.id as po', 'product.product_name', 'i.quantity_received', 'w.warehouse_name']);
        if ($request->boolean('export')) {
            Gate::authorize('inventory.export');

            return ReportCsv::download('penerimaan-barang.csv', ['Penerimaan', 'Supplier PO', 'Supplier', 'Gudang', 'Tanggal', 'Barang', 'Jumlah', 'Status'],
                $receipts->cursor()->map(fn ($r) => [$r->receipt_number, $r->po, $r->supplier_name, $r->warehouse_name, $r->receipt_date, $r->product_name, $r->quantity_received, $r->status]));
        }
        $receipts = $receipts->paginate(20)->withQueryString();

        return view('warehouse.receipts', compact('receipts'));
    }

    public function showReceipt(Request $request, int $id): View
    {
        $receipt = GoodsReceipt::whereKey($id)->whereNull('deleted_at')
            ->with(['items.product', 'items.stockMovements.serial', 'warehouse'])->firstOrFail();

        return view($request->routeIs('goods-receipts.print') ? 'print.receipts.show' : 'warehouse.receipt', compact('receipt'));
    }

    public function receiptForm(Request $request): View
    {
        $lines = DB::table('supplier_purchase_order_items as i')->join('supplier_purchase_orders as p', 'p.id', '=', 'i.supplier_po_id')
            ->where('i.kind', 'Barang')->whereIn('p.status', ['Sent', 'Partially Received'])->whereColumn('i.received', '<', 'i.quantity')
            ->orderByDesc('p.id')->get(['i.*', 'p.supplier_name']);
        $products = Product::active()->where('product_type', 'Barang')->orderBy('product_name')->get();
        $warehouses = Warehouse::notDeleted()->where('is_active', true)->orderBy('warehouse_name')->get();

        $orders = $lines->unique('supplier_po_id');
        $selected = (int) old('supplier_po_id', $request->integer('supplier_po_id') ?: $orders->first()?->supplier_po_id);
        $lines = $lines->where('supplier_po_id', $selected);

        return view('warehouse.receipt-form', compact('lines', 'products', 'warehouses', 'orders', 'selected'));
    }

    public function receive(StoreGoodsReceiptRequest $request, ReceiveGoodsService $service): RedirectResponse
    {
        $request->validate(['supplier_po_item_id' => ['required', 'integer']]);
        $receipt = $service->receive($request->user(), $request->validated());

        return redirect()->route('goods-receipts.index')->with('success', 'Penerimaan '.$receipt->receipt_number.($receipt->status === GoodsReceiptStatus::Draft ? ' menunggu registrasi serial.' : ' berhasil diposting.'));
    }

    public function receiveOrder(Request $request, ReceiveGoodsService $service): RedirectResponse
    {
        $data = $request->validate([
            'request_key' => ['required', 'uuid'], 'supplier_po_id' => ['required', 'integer'], 'warehouse_id' => ['required', 'integer'],
            'receipt_date' => ['required', 'date_format:Y-m-d'], 'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'max:150'], 'items.*.line_id' => ['required', 'integer', 'distinct'],
            'items.*.product_id' => ['nullable', 'integer'], 'items.*.quantity' => ['required', 'integer', 'between:0,1000000'],
        ]);
        $receipt = $service->receiveOrder($request->user(), $data);

        return redirect()->route('goods-receipts.index')->with('success', 'Penerimaan '.$receipt->receipt_number.' disimpan.');
    }

    public function serialForm(Request $request, int $id): View
    {
        $receipt = DB::table('goods_receipts as r')->join('goods_receipt_items as i', 'i.receipt_id', '=', 'r.receipt_id')
            ->where('r.receipt_id', $id)->where('r.status', 'Draft')->whereNull('r.deleted_at')
            ->whereNotNull('i.supplier_po_item_id')->when($request->integer('item'), fn ($q, $item) => $q->where('i.receipt_item_id', $item))
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('stock_movements as m')->whereColumn('m.receipt_item_id', 'i.receipt_item_id'))
            ->firstOrFail(['i.receipt_item_id', 'r.receipt_id', 'r.receipt_number', 'i.quantity_received']);

        return view('warehouse.serial-form', compact('receipt'));
    }

    public function register(Request $request, int $id, ReceiveGoodsService $service): RedirectResponse
    {
        $input = $request->validate(['serial_text' => ['required', 'string'], 'receipt_item_id' => ['nullable', 'integer']]);
        $numbers = array_map('trim', preg_split('/\R/', trim($input['serial_text']), -1, PREG_SPLIT_NO_EMPTY));
        Validator::validate(['numbers' => $numbers], ['numbers' => ['required', 'array'], 'numbers.*' => ['required', 'max:120', 'distinct:ignore_case']]);
        $service->registerSerials($request->user(), $id, $numbers, $input['receipt_item_id'] ?? null);

        return redirect()->route('goods-receipts.index')->with('success', 'Serial terdaftar dan stok sudah tersedia.');
    }

    public function deliveries(Request $request): View|StreamedResponse
    {
        $notes = DB::table('goods_issues as g')->join('sales_orders as s', 's.sales_order_id', '=', 'g.sales_order_id')
            ->whereNull('g.deleted_at')
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%'.$request->string('search').'%';
                $q->where(fn ($q) => $q->where('g.goods_issue_number', 'like', $term)->orWhere('s.so_number', 'like', $term)->orWhere('g.recipient', 'like', $term)->orWhere('s.ship_to_name_snapshot', 'like', $term));
            })->orderByDesc('g.goods_issue_id')->select(['g.*', 's.so_number', 's.ship_to_name_snapshot']);
        if ($request->boolean('export')) {
            abort_unless($request->user()->canAny(['inventory.export', 'delivery_notes.export']), 403);

            return ReportCsv::download('delivery-note.csv', ['Delivery Note', 'Sales Order', 'Customer', 'Tanggal', 'Penerima', 'Status'],
                $notes->cursor()->map(fn ($n) => [$n->goods_issue_number, $n->so_number, $n->ship_to_name_snapshot, $n->delivery_date, $n->recipient, $n->status]));
        }
        $notes = $notes->paginate(20)->withQueryString();

        return view('warehouse.deliveries', compact('notes'));
    }

    public function receiptDeliveries(Request $request, int $id): View|RedirectResponse
    {
        $receipt = GoodsReceipt::whereNull('deleted_at')->findOrFail($id);
        $notes = DB::table('goods_issues as g')
            ->join('goods_issue_items as i', 'i.goods_issue_id', '=', 'g.goods_issue_id')
            ->join('goods_receipt_items as r', 'r.receipt_item_id', '=', 'i.source_receipt_item_id')
            ->where('r.receipt_id', $id)->where('g.status', 'Posted')->whereNull('g.deleted_at')
            ->when($request->integer('item'), fn ($query, $item) => $query->where('r.receipt_item_id', $item))
            ->distinct()->orderBy('g.goods_issue_id')->get(['g.goods_issue_id', 'g.goods_issue_number', 'g.delivery_date']);
        if ($notes->count() === 1) {
            return redirect()->route('delivery-notes.print', $notes->first()->goods_issue_id);
        }

        return view('warehouse.receipt-deliveries', compact('receipt', 'notes'));
    }

    public function delivery(Request $request, int $id): View
    {
        $note = DB::table('goods_issues as g')->join('sales_orders as s', 's.sales_order_id', '=', 'g.sales_order_id')
            ->leftJoin('users as u', 'u.user_id', '=', 'g.created_by')
            ->where('g.goods_issue_id', $id)->whereNull('g.deleted_at')
            ->when($request->routeIs('delivery-notes.print'), fn ($q) => $q->where('g.status', 'Posted'))
            ->first(['g.*', 's.so_number', 's.ship_to_name_snapshot', 's.ship_to_address_snapshot', 's.contact_phone_snapshot', 's.sold_to_name_snapshot', 'u.name as issuer']);
        abort_if(! $note, 404);
        $items = DB::table('goods_issue_items as i')->join('sales_order_items as s', 's.so_item_id', '=', 'i.so_item_id')
            ->join('warehouses as w', 'w.warehouse_id', '=', 'i.warehouse_id')->where('i.goods_issue_id', $id)
            ->leftJoin('goods_receipt_items as r', 'r.receipt_item_id', '=', 'i.source_receipt_item_id')
            ->leftJoin('goods_receipts as gr', 'gr.receipt_id', '=', 'r.receipt_id')
            ->leftJoin('supplier_purchase_order_items as l', 'l.id', '=', 'r.supplier_po_item_id')
            ->orderBy('i.goods_issue_item_id')->get(['i.goods_issue_item_id', 's.product_code_snapshot', 's.product_name_snapshot', 'w.warehouse_name', 'i.quantity_issued', 'i.unit', 'gr.receipt_number', 'l.supplier_po_id']);
        $serials = DB::table('stock_movements as m')->join('product_serials as sn', 'sn.serial_id', '=', 'm.serial_id')
            ->whereIn('m.goods_issue_item_id', $items->pluck('goods_issue_item_id'))->orderBy('sn.serial_number')->get(['m.goods_issue_item_id', 'sn.serial_number'])->groupBy('goods_issue_item_id');

        return view($request->routeIs('delivery-notes.print') ? 'print.delivery-notes.show' : 'warehouse.delivery', compact('note', 'items', 'serials'));
    }
}
