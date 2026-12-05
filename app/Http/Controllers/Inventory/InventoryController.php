<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Services\Inventory\InventoryQueryService;
use App\Services\Inventory\ReceiptAllocationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InventoryController extends Controller
{
    public function __construct(private InventoryQueryService $query) {}

    public function __invoke(Request $request): View|RedirectResponse
    {
        $data = $request->validate(['sales_order_id' => ['nullable', 'integer', 'min:1']]);

        $in = $request->routeIs('inventory.goods-in.create');
        $delivery = $request->routeIs('delivery-notes.create');
        $out = $delivery || $request->routeIs('inventory.goods-out.create');
        if (! $in && ! $out && ($request->input('action') === 'goods-out' || ! empty($data['sales_order_id']))) {
            return redirect()->route('inventory.goods-out.create', $data);
        }

        $orders = $out ? collect($this->query->orders()) : collect();
        $sources = $delivery ? app(ReceiptAllocationService::class)->available()->get()->unique('supplier_po_id')->values() : collect();
        $source = $sources->firstWhere('supplier_po_id', $request->integer('supplier_po_id')) ?? $sources->first();
        if ($source?->sales_order_id) {
            $orders = $orders->where('id', $source->sales_order_id)->values();
        }

        return view($in || $out ? 'inventory.form' : 'inventory.index', ['goodsOut' => $out, 'delivery' => $delivery, 'sources' => $sources, 'source' => $source, 'inventory' => [
            'supplier_po_id' => $source?->supplier_po_id,
            'summary' => $in || $out ? null : $this->query->summary(), 'stocks' => $in || $out ? [] : $this->query->stocks([]),
            'products' => $request->user()->can('inventory.create') && $request->user()->can('inventory.post') ? $this->query->products() : [],
            'warehouses' => $this->query->warehouses(),
            'orders' => $orders->all(),
            'sales_order_id' => $data['sales_order_id'] ?? null,
            'urls' => [
                'stocks' => route('inventory.stocks'), 'movements' => route('inventory.movements'),
                'orders' => route('inventory.orders'), 'order' => route('inventory.orders.show', ['salesOrder' => '__ID__']),
                'receive' => route('inventory.goods-receipts.store'), 'dispatch' => route($delivery ? 'delivery-notes.store' : 'inventory.goods-issues.store'),
                'export' => route('inventory.export', ['table' => '__TABLE__']),
            ],
        ]]);
    }

    private function filters(Request $request): array
    {
        return $request->validate([
            'search' => ['nullable', 'string', 'max:191'], 'warehouse_id' => ['nullable', 'integer', 'min:1'],
            'page' => ['nullable', 'integer', 'min:1'], 'per_page' => ['nullable', Rule::in([5, 10, 25, 50])],
        ]);
    }

    public function stocks(Request $request): JsonResponse
    {
        return response()->json(['stocks' => $this->query->stocks($this->filters($request)), 'summary' => $this->query->summary()]);
    }

    public function movements(Request $request): JsonResponse
    {
        return response()->json($this->query->movements($this->filters($request)));
    }

    public function orders(): JsonResponse
    {
        return response()->json($this->query->orders());
    }

    public function order(string $salesOrder): JsonResponse
    {
        return response()->json($this->query->order($salesOrder));
    }

    public function export(Request $request, string $table): JsonResponse
    {
        $filters = $this->filters($request);
        $rows = $table === 'stocks'
            ? $this->query->stockQuery($filters)->orderBy('p.sku')->orderBy('w.warehouse_id')->get()->map(fn ($r) => $this->query->stockRow($r))
            : $this->query->movementRows($this->query->movementQuery($filters)->orderByDesc('m.movement_date')->orderByDesc('m.movement_id')->get());

        return response()->json($rows);
    }
}
