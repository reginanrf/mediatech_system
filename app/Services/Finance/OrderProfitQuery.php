<?php

namespace App\Services\Finance;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class OrderProfitQuery
{
    public function orders(bool $includeCancelled = false): Builder
    {
        $purchases = DB::table('supplier_purchase_orders as p')->join('supplier_purchase_order_items as l', 'l.supplier_po_id', '=', 'p.id')
            ->where('p.status', '<>', 'Cancelled')->groupBy('p.sales_order_id')
            ->selectRaw("p.sales_order_id, COUNT(DISTINCT p.id) as po_count, SUM(l.quantity * l.unit_cost) as purchase_cost, MAX(CASE WHEN p.status = 'Draft' THEN 1 ELSE 0 END) as has_draft, MAX(CASE WHEN l.kind = 'Jasa' THEN 1 ELSE 0 END) as has_service, SUM(CASE WHEN l.kind = 'Barang' THEN l.quantity ELSE 0 END) as goods_ordered");
        $receipts = DB::table('goods_receipt_items as r')->join('goods_receipts as g', 'g.receipt_id', '=', 'r.receipt_id')
            ->join('supplier_purchase_order_items as l', 'l.id', '=', 'r.supplier_po_item_id')
            ->join('supplier_purchase_orders as p', 'p.id', '=', 'l.supplier_po_id')
            ->whereIn('g.status', ['Posted', 'Draft'])->whereNull('g.deleted_at')->groupBy('p.sales_order_id')
            ->selectRaw('p.sales_order_id, SUM(r.quantity_received * r.unit_cost) as received_cost, SUM(r.quantity_received) as goods_received');
        $ordered = DB::table('supplier_purchase_order_items as l')->join('supplier_purchase_orders as p', 'p.id', '=', 'l.supplier_po_id')
            ->whereNotIn('p.status', ['Draft', 'Cancelled'])->groupBy('l.so_item_id')->selectRaw('l.so_item_id, SUM(l.quantity) as ordered');
        $allocated = DB::table('goods_issue_items as i')->join('goods_issues as g', 'g.goods_issue_id', '=', 'i.goods_issue_id')
            ->join('goods_receipt_items as r', 'r.receipt_item_id', '=', 'i.source_receipt_item_id')
            ->where('g.status', 'Posted')->whereNull('g.deleted_at')->groupBy('i.so_item_id')
            ->selectRaw('i.so_item_id, SUM(i.quantity_issued) AS shipped, SUM(i.quantity_issued * r.unit_cost) AS cost');
        $coverage = DB::table('sales_order_items as line')
            ->leftJoinSub($ordered, 'purchased', 'purchased.so_item_id', '=', 'line.so_item_id')
            ->leftJoinSub($allocated, 'dn', 'dn.so_item_id', '=', 'line.so_item_id')
            ->groupBy('line.sales_order_id')->selectRaw('line.sales_order_id,
                MIN(CASE WHEN purchased.ordered >= line.quantity_ordered THEN 1 ELSE 0 END) AS purchased_all,
                MIN(CASE WHEN dn.shipped = line.quantity_ordered THEN 1 ELSE 0 END) AS shipped_all, SUM(dn.cost) AS delivered_cost');

        return DB::table('sales_orders as s')
            ->leftJoinSub($purchases, 'po', 'po.sales_order_id', '=', 's.sales_order_id')
            ->leftJoinSub($coverage, 'coverage', 'coverage.sales_order_id', '=', 's.sales_order_id')
            ->leftJoinSub($receipts, 'gr', 'gr.sales_order_id', '=', 's.sales_order_id')
            ->select('s.sales_order_id', 's.so_number', 's.order_date', 's.sold_to_name_snapshot', 's.salesperson_user_id', 's.sales_name_snapshot', 's.status',
                's.grand_total', 'coverage.purchased_all', 'po.goods_ordered', 'po.has_service', 'gr.goods_received', 'po.po_count', 'po.purchase_cost', 'gr.received_cost')
            ->selectRaw('s.subtotal - s.discount_amount AS revenue, CASE WHEN coverage.purchased_all = 1 AND po.has_draft = 0 THEN s.subtotal - s.discount_amount - po.purchase_cost END AS estimated_profit,
                CASE WHEN coverage.shipped_all = 1 THEN s.subtotal - s.discount_amount - coverage.delivered_cost END AS received_profit')
            ->when(! $includeCancelled, fn ($q) => $q->where('s.status', '<>', 'Cancelled'));
    }
}
