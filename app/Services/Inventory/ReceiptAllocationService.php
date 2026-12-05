<?php

namespace App\Services\Inventory;

use App\Models\Sales\SalesOrderItem;
use Brick\Math\BigDecimal;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReceiptAllocationService
{
    public function available(): Builder
    {
        return DB::table('goods_receipt_items as r')->join('goods_receipts as g', 'g.receipt_id', '=', 'r.receipt_id')
            ->join('supplier_purchase_order_items as l', 'l.id', '=', 'r.supplier_po_item_id')
            ->join('supplier_purchase_orders as po', 'po.id', '=', 'l.supplier_po_id')
            ->whereIn('g.status', ['Draft', 'Posted'])->whereNull('g.deleted_at')
            ->whereExists(fn ($q) => $q->selectRaw('1')->from('stock_movements as posted')->whereColumn('posted.receipt_item_id', 'r.receipt_item_id'))
            ->whereRaw('r.quantity_received > r.allocated_quantity')
            ->select('r.receipt_item_id', 'r.product_id', 'g.warehouse_id', 'g.receipt_number', 'l.supplier_po_id', 'po.supplier_name', 'l.so_item_id', 'po.sales_order_id')
            ->selectRaw('r.quantity_received - r.allocated_quantity AS available');
    }

    // Posting holds the product and warehouse locks for the duration of this check and the issue write.
    public function allocate(SalesOrderItem $item, array $line, BigDecimal $balance, BigDecimal $previouslyIssued): void
    {
        $pool = $this->available()->where('r.product_id', $item->product_id)->where('g.warehouse_id', $line['warehouse_id'])->lockForUpdate()->get();
        $selected = $line['source_receipt_item_id'] ?? null;
        $quantity = BigDecimal::of((string) $line['quantity']);
        if (! $selected) {
            $reserved = BigDecimal::zero();
            foreach ($pool as $source) {
                $reserved = $reserved->plus((string) $source->available);
            }
            if ($quantity->plus($previouslyIssued)->isGreaterThan($balance->minus($reserved))) {
                throw ValidationException::withMessages(['items' => 'Pilih sumber penerimaan yang sesuai. Stok bebas tidak mencukupi.']);
            }
            if ($line['serial_ids'] && DB::table('stock_movements')->whereIn('serial_id', $line['serial_ids'])
                ->whereIn('receipt_item_id', $pool->pluck('receipt_item_id'))->exists()) {
                throw ValidationException::withMessages(['items' => 'Serial ini memerlukan sumber penerimaan.']);
            }

            return;
        }
        $source = $pool->firstWhere('receipt_item_id', $selected);
        if (! $source || ($source->so_item_id && $source->so_item_id != $item->getKey())
            || ($source->sales_order_id && $source->sales_order_id != $item->sales_order_id)
            || $quantity->isGreaterThan((string) $source->available)) {
            throw ValidationException::withMessages(['items' => 'Sumber penerimaan tidak sesuai dengan SO, gudang, produk, atau jumlah pengiriman.']);
        }
        if ($line['serial_ids'] && DB::table('stock_movements')->where('receipt_item_id', $selected)
            ->whereIn('serial_id', $line['serial_ids'])->distinct()->count('serial_id') !== count($line['serial_ids'])) {
            throw ValidationException::withMessages(['items' => 'Pilih serial dari penerimaan yang sama.']);
        }
        DB::table('goods_receipt_items')->where('receipt_item_id', $selected)->increment('allocated_quantity', $quantity->toInt());
    }
}
