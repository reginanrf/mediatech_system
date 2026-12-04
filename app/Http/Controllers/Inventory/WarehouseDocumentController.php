<?php

namespace App\Http\Controllers\Inventory;

use App\Enums\GoodsReceiptStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StoreGoodsReceiptRequest;
use App\Models\Inventory\Product;
use App\Models\Inventory\Warehouse;
use App\Services\Inventory\ReceiveGoodsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class WarehouseDocumentController extends Controller
{
    public function receipts(): View
    {
        $receipts = DB::table('goods_receipts as r')->join('goods_receipt_items as i', 'i.receipt_id', '=', 'r.receipt_id')
            ->leftJoin('supplier_purchase_order_items as l', 'l.id', '=', 'i.supplier_po_item_id')
            ->leftJoin('supplier_purchase_orders as p', 'p.id', '=', 'l.supplier_po_id')
            ->join('products as product', 'product.product_id', '=', 'i.product_id')
            ->join('warehouses as w', 'w.warehouse_id', '=', 'r.warehouse_id')
            ->whereNull('r.deleted_at')->orderByDesc('r.receipt_id')
            ->paginate(20, ['r.receipt_id', 'r.receipt_number', 'r.receipt_date', 'r.status', 'p.supplier_name', 'p.id as po', 'product.product_name', 'i.quantity_received', 'w.warehouse_name']);
        $lines = DB::table('supplier_purchase_order_items as i')->join('supplier_purchase_orders as p', 'p.id', '=', 'i.supplier_po_id')
            ->where('i.kind', 'Barang')->whereIn('p.status', ['Sent', 'Partially Received'])->whereColumn('i.received', '<', 'i.quantity')
            ->orderByDesc('p.id')->get(['i.*', 'p.supplier_name']);
        $products = Product::active()->where('product_type', 'Barang')->orderBy('product_name')->get();
        $warehouses = Warehouse::notDeleted()->where('is_active', true)->orderBy('warehouse_name')->get();

        return view('warehouse.receipts', compact('receipts', 'lines', 'products', 'warehouses'));
    }

    public function receive(StoreGoodsReceiptRequest $request, ReceiveGoodsService $service): RedirectResponse
    {
        $request->validate(['supplier_po_item_id' => ['required', 'integer']]);
        $receipt = $service->receive($request->user(), $request->validated());

        return back()->with('success', 'Penerimaan '.$receipt->receipt_number.($receipt->status === GoodsReceiptStatus::Draft ? ' menunggu registrasi serial.' : ' berhasil diposting.'));
    }

    public function register(Request $request, int $id, ReceiveGoodsService $service): RedirectResponse
    {
        $input = $request->validate(['serial_text' => ['required', 'string']]);
        $numbers = array_map('trim', preg_split('/\R/', trim($input['serial_text']), -1, PREG_SPLIT_NO_EMPTY));
        Validator::validate(['numbers' => $numbers], ['numbers' => ['required', 'array'], 'numbers.*' => ['required', 'max:120', 'distinct:ignore_case']]);
        $service->registerSerials($request->user(), $id, $numbers);

        return back()->with('success', 'Serial terdaftar dan stok sudah tersedia.');
    }

    public function deliveries(): View
    {
        $notes = DB::table('goods_issues as g')->join('sales_orders as s', 's.sales_order_id', '=', 'g.sales_order_id')
            ->whereNull('g.deleted_at')->orderByDesc('g.goods_issue_id')->paginate(20, ['g.*', 's.so_number', 's.ship_to_name_snapshot']);

        return view('warehouse.deliveries', compact('notes'));
    }

    public function delivery(int $id): View
    {
        $note = DB::table('goods_issues as g')->join('sales_orders as s', 's.sales_order_id', '=', 'g.sales_order_id')
            ->where('g.goods_issue_id', $id)->whereNull('g.deleted_at')->first(['g.*', 's.so_number', 's.ship_to_name_snapshot', 's.ship_to_address_snapshot']);
        abort_if(! $note, 404);
        $items = DB::table('goods_issue_items as i')->join('sales_order_items as s', 's.so_item_id', '=', 'i.so_item_id')
            ->join('warehouses as w', 'w.warehouse_id', '=', 'i.warehouse_id')->where('i.goods_issue_id', $id)
            ->leftJoin('goods_receipt_items as r', 'r.receipt_item_id', '=', 'i.source_receipt_item_id')
            ->leftJoin('goods_receipts as gr', 'gr.receipt_id', '=', 'r.receipt_id')
            ->leftJoin('supplier_purchase_order_items as l', 'l.id', '=', 'r.supplier_po_item_id')
            ->get(['i.goods_issue_item_id', 's.product_name_snapshot', 'w.warehouse_name', 'i.quantity_issued', 'i.unit', 'gr.receipt_number', 'l.supplier_po_id']);
        $serials = DB::table('stock_movements as m')->join('product_serials as sn', 'sn.serial_id', '=', 'm.serial_id')
            ->whereIn('m.goods_issue_item_id', $items->pluck('goods_issue_item_id'))->get(['m.goods_issue_item_id', 'sn.serial_number'])->groupBy('goods_issue_item_id');

        return view('warehouse.delivery', compact('note', 'items', 'serials'));
    }
}
