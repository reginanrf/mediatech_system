<?php

namespace App\Http\Controllers\Purchasing;

use App\Http\Controllers\Controller;
use App\Models\Inventory\Product;
use App\Services\Audit\AuditLogService;
use App\Support\ReportCsv;
use Brick\Math\BigDecimal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SupplierPurchaseOrderController extends Controller
{
    public function index(Request $request): View|StreamedResponse
    {
        $orders = DB::table('supplier_purchase_orders as p')
            ->leftJoin('sales_orders as so', 'so.sales_order_id', '=', 'p.sales_order_id')
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%'.$request->string('search').'%';
                $q->where(fn ($row) => $row->where('p.supplier_name', 'like', $term)->orWhere('so.so_number', 'like', $term)->orWhere('p.id', (int) str_ireplace('SPO-', '', $request->string('search'))));
            })
            ->when($request->filled('status'), fn ($q) => $q->where('p.status', $request->string('status')))
            ->select('p.*', 'so.so_number')->selectSub(DB::table('supplier_purchase_order_items as i')->selectRaw('SUM(i.quantity * i.unit_cost)')->whereColumn('i.supplier_po_id', 'p.id'), 'total')
            ->orderByDesc('p.id');
        if ($request->boolean('export')) {
            Gate::authorize('supplier_pos.export');

            return ReportCsv::download('supplier-po.csv', ['Supplier PO', 'Supplier', 'Sales Order', 'Tanggal', 'Target diterima', 'Total', 'Status'],
                $orders->cursor()->map(fn ($row) => ['SPO-'.$row->id, $row->supplier_name, $row->so_number, $row->order_date, $row->requested_delivery_date, $row->total, $row->status]));
        }
        $orders = $orders->paginate(20)->withQueryString();

        return view('purchasing.index', compact('orders'));
    }

    public function form(Request $request, ?int $id = null): View
    {
        $sales = DB::table('sales_orders')->where('status', '<>', 'Cancelled')->orderByDesc('sales_order_id')->get(['sales_order_id', 'so_number']);
        $draft = null;
        if ($id !== null) {
            abort_unless($request->user()->can('supplier_pos.update'), 403);
            $draft = DB::table('supplier_purchase_orders')->where('status', 'Draft')->find($id);
            abort_if(! $draft, 404);
        }
        $source = $draft?->sales_order_id ?? $request->integer('sales_order_id');
        $lines = $source ? DB::table('sales_order_items')->where('sales_order_id', $source)
            ->get(['so_item_id', 'item_kind_snapshot as kind', 'product_name_snapshot as description', 'quantity_ordered as quantity', 'unit_price as selling_price', 'unit_snapshot as unit', 'product_id', 'product_id as so_product_id']) : collect();

        if ($draft) {
            $lines = DB::table('supplier_purchase_order_items as i')->leftJoin('sales_order_items as so', 'so.so_item_id', '=', 'i.so_item_id')
                ->where('i.supplier_po_id', $draft->id)->orderBy('i.id')->get(['i.*', 'so.unit_price as selling_price', 'so.product_id as so_product_id']);
        }

        $products = Product::active()->where('product_type', 'Barang')->orderBy('product_name')->get(['product_id', 'product_name', 'sku']);

        return view('purchasing.form', compact('sales', 'source', 'lines', 'draft', 'products'));
    }

    public function save(Request $request, AuditLogService $audit, ?int $id = null): RedirectResponse
    {
        $data = $request->validate([
            'order_date' => ['sometimes', 'required', 'date'],
            'requested_delivery_date' => ['nullable', 'date', 'after_or_equal:order_date'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'items.*.unit' => ['nullable', 'string', 'max:100'],
            'items.*.specification' => ['nullable', 'string', 'max:2000'],
            'items.*.product_id' => ['nullable', 'integer', Rule::exists('products', 'product_id')->where('product_type', 'Barang')],
            'supplier_name' => ['required', 'string', 'max:255'],
            'sales_order_id' => ['nullable', Rule::exists('sales_orders', 'sales_order_id')->where(fn ($q) => $q->where('status', '<>', 'Cancelled'))],
            'items' => ['required', 'array', 'min:1', 'max:150'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.so_item_id' => ['nullable', 'integer', Rule::exists('sales_order_items', 'so_item_id')->where('sales_order_id', $request->input('sales_order_id'))],
            'items.*.kind' => ['sometimes', Rule::in(['Barang', 'Jasa'])],
            'items.*.quantity' => ['required', 'integer', 'between:1,1000000'],
            'items.*.unit_cost' => ['required', 'numeric', 'decimal:0,2', 'between:0,999999999999.99'],
        ]);
        $id = DB::transaction(function () use ($data, $request, $audit, $id) {
            $values = ['order_date' => $data['order_date'] ?? today()->toDateString(), 'requested_delivery_date' => $data['requested_delivery_date'] ?? null,
                'notes' => $data['notes'] ?? null, 'supplier_name' => $data['supplier_name'], 'sales_order_id' => $data['sales_order_id'] ?? null, 'updated_at' => now()];
            $action = $id === null ? 'CREATE' : 'UPDATE';
            if ($id !== null) {
                $order = DB::table('supplier_purchase_orders')->where('id', $id)->lockForUpdate()->first();
                abort_if(! $order, 404);
                if ($order->status !== 'Draft') {
                    throw ValidationException::withMessages(['status' => 'Hanya draft yang dapat diubah.']);
                }
                DB::table('supplier_purchase_orders')->where('id', $id)->update($values);
                DB::table('supplier_purchase_order_items')->where('supplier_po_id', $id)->delete();
            } else {
                $id = DB::table('supplier_purchase_orders')->insertGetId($values + ['created_by' => $request->user()->getKey(), 'created_at' => now()]);
            }
            foreach ($data['items'] as $item) {
                $soProduct = empty($item['so_item_id']) ? null : DB::table('sales_order_items')->where('so_item_id', $item['so_item_id'])->value('product_id');
                DB::table('supplier_purchase_order_items')->insert(['unit' => $item['unit'] ?? null, 'specification' => $item['specification'] ?? null,
                    'product_id' => $soProduct ?? ($item['product_id'] ?? null), 'supplier_po_id' => $id, 'description' => $item['description'],
                    'so_item_id' => $item['so_item_id'] ?? null, 'kind' => $item['kind'] ?? 'Barang', 'quantity' => $item['quantity'], 'unit_cost' => $item['unit_cost']]);
            }
            $audit->record($request->user(), $action, 'SUPPLIER_PO', $id, 'Draft Supplier PO disimpan.');

            return $id;
        });

        return redirect()->route('supplier-pos.show', $id);
    }

    public function show(int $id): View
    {
        $order = DB::table('supplier_purchase_orders')->find($id);
        abort_if(! $order, 404);
        $items = DB::table('supplier_purchase_order_items')->where('supplier_po_id', $id)->orderBy('id')->get();

        return view('purchasing.show', compact('order', 'items'));
    }

    public function print(int $id): View
    {
        $order = DB::table('supplier_purchase_orders as p')
            ->leftJoin('users as u', 'u.user_id', '=', 'p.created_by')
            ->leftJoin('sales_orders as so', 'so.sales_order_id', '=', 'p.sales_order_id')
            ->where('p.id', $id)->firstOrFail(['p.*', 'u.name as purchaser', 'so.so_number']);
        $items = DB::table('supplier_purchase_order_items as i')
            ->leftJoin('sales_order_items as s', 's.so_item_id', '=', 'i.so_item_id')
            ->where('i.supplier_po_id', $id)->orderBy('i.id')
            ->get(['i.description', 'i.specification', 'i.unit', 'i.quantity', 'i.unit_cost as unit_price', 's.product_code_snapshot']);
        $total = BigDecimal::zero();
        foreach ($items as $item) {
            $item->subtotal = BigDecimal::of($item->unit_price)->multipliedBy($item->quantity);
            $total = $total->plus($item->subtotal);
        }

        return view('print.supplier-pos.show', compact('order', 'items', 'total'));
    }

    public function update(Request $request, int $id, AuditLogService $audit): RedirectResponse
    {
        $status = $request->validate(['status' => ['required', Rule::in(['Sent', 'Cancelled'])]])['status'];
        DB::transaction(function () use ($id, $status, $audit, $request) {
            $order = DB::table('supplier_purchase_orders')->where('id', $id)->lockForUpdate()->first();
            abort_if(! $order, 404);
            if ($order->status !== 'Draft' && ! ($order->status === 'Sent' && $status === 'Cancelled')) {
                throw ValidationException::withMessages(['status' => 'Status Supplier PO sudah berubah.']);
            }
            DB::table('supplier_purchase_orders')->where('id', $id)->update(['status' => $status, 'updated_at' => now()]);
            $audit->record($request->user(), 'UPDATE_STATUS', 'SUPPLIER_PO', $id, 'Status Supplier PO diperbarui.', ['status' => $order->status], ['status' => $status]);
        });

        return back();
    }
}
