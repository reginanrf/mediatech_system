<?php

namespace App\Http\Controllers\Purchasing;

use App\Http\Controllers\Controller;
use App\Services\Audit\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SupplierPurchaseOrderController extends Controller
{
    public function index(Request $request): View
    {
        $orders = DB::table('supplier_purchase_orders as p')
            ->leftJoin('sales_orders as so', 'so.sales_order_id', '=', 'p.sales_order_id')
            ->select('p.*', 'so.so_number')->orderByDesc('p.id')->paginate(20);
        $sales = DB::table('sales_orders')->where('status', '<>', 'Cancelled')->orderByDesc('sales_order_id')->get(['sales_order_id', 'so_number']);
        $draft = null;
        if ($request->filled('edit')) {
            abort_unless($request->user()->can('supplier_pos.update'), 403);
            $draft = DB::table('supplier_purchase_orders')->where('status', 'Draft')->find($request->integer('edit'));
            abort_if(! $draft, 404);
        }
        $source = $draft?->sales_order_id ?? $request->integer('sales_order_id');
        $lines = $source ? DB::table('sales_order_items')->where('sales_order_id', $source)
            ->get(['so_item_id', 'item_kind_snapshot as kind', 'product_name_snapshot as description', 'quantity_ordered as quantity', 'unit_price as selling_price']) : collect();

        if ($draft) {
            $lines = DB::table('supplier_purchase_order_items as i')->leftJoin('sales_order_items as so', 'so.so_item_id', '=', 'i.so_item_id')
                ->where('i.supplier_po_id', $draft->id)->orderBy('i.id')->get(['i.*', 'so.unit_price as selling_price']);
        }

        return view('purchasing.index', compact('orders', 'sales', 'source', 'lines', 'draft'));
    }

    public function save(Request $request, AuditLogService $audit, ?int $id = null): RedirectResponse
    {
        $data = $request->validate([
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
            $values = ['supplier_name' => $data['supplier_name'], 'sales_order_id' => $data['sales_order_id'] ?? null, 'updated_at' => now()];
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
                DB::table('supplier_purchase_order_items')->insert(['supplier_po_id' => $id, 'description' => $item['description'],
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
