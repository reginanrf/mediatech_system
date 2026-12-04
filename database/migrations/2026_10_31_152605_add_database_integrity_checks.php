<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const CHECKS = [
        ['quotation_items', 'chk_quotation_items_quantity', 'quantity > 0'],
        ['sales_order_items', 'chk_sales_order_items_quantity', 'quantity_ordered > 0 AND quantity_delivered >= 0 AND quantity_delivered <= quantity_ordered'],
        ['goods_receipt_items', 'chk_goods_receipt_items_quantity', 'quantity_received > 0'],
        ['goods_issue_items', 'chk_goods_issue_items_quantity', 'quantity_issued > 0'],
        ['invoice_items', 'chk_invoice_items_quantity', 'quantity > 0'],
        ['payment_allocations', 'chk_payment_allocations_amount', 'allocated_amount > 0'],
        ['payments', 'chk_payments_amount', 'amount > 0'],
        ['petty_cash_transactions', 'chk_petty_cash_amount', 'amount > 0'],
        ['commission_rules', 'chk_commission_rule_range', 'maximum_basis_amount IS NULL OR maximum_basis_amount >= minimum_basis_amount'],
        ['commission_rules', 'chk_commission_rule_value', 'commission_value >= 0'],
        ['stock_movements', 'chk_stock_movement_quantity', 'quantity > 0'],
        ['cash_transactions', 'chk_cash_transaction_single_source', "(payment_id IS NOT NULL AND petty_cash_id IS NULL AND source_type = 'PAYMENT') OR (payment_id IS NULL AND petty_cash_id IS NOT NULL AND source_type = 'PETTY_CASH')"],
        ['quotations', 'chk_quotations_totals', 'subtotal >= 0 AND discount_amount >= 0 AND discount_amount <= subtotal AND tax_rate >= 0 AND tax_rate <= 100 AND tax_amount >= 0 AND other_charges >= 0 AND grand_total >= 0'],
        ['sales_orders', 'chk_sales_orders_totals', 'subtotal >= 0 AND discount_amount >= 0 AND discount_amount <= subtotal AND tax_rate >= 0 AND tax_rate <= 100 AND tax_amount >= 0 AND other_charges >= 0 AND grand_total >= 0'],
        ['cash_transactions', 'chk_cash_transactions_amount', 'amount > 0'],
        ['invoices', 'chk_invoice_totals', 'subtotal >= 0 AND discount_amount >= 0 AND tax_amount >= 0 AND other_charges >= 0 AND grand_total >= 0'],
        ['stock_movements', 'chk_stock_movement_source', "(movement_type = 'GOODS_IN' AND receipt_item_id IS NOT NULL AND goods_issue_item_id IS NULL AND reversal_of_movement_id IS NULL) OR (movement_type = 'GOODS_OUT' AND goods_issue_item_id IS NOT NULL AND receipt_item_id IS NULL AND reversal_of_movement_id IS NULL) OR (movement_type IN ('ADJUSTMENT_IN','ADJUSTMENT_OUT','OPENING_BALANCE') AND receipt_item_id IS NULL AND goods_issue_item_id IS NULL AND reversal_of_movement_id IS NULL AND adjustment_reason IS NOT NULL) OR (movement_type IN ('REVERSAL_IN','REVERSAL_OUT') AND reversal_of_movement_id IS NOT NULL AND receipt_item_id IS NULL AND goods_issue_item_id IS NULL)"],
    ];

    // MySQL disallows SET NULL on columns used by a CHECK. Posted movements
    // retain their source documents, so these references must restrict deletion.
    private const SOURCES = [
        ['cash_transactions', 'payment_id', 'payments', 'payment_id'],
        ['cash_transactions', 'petty_cash_id', 'petty_cash_transactions', 'petty_cash_id'],
        ['stock_movements', 'receipt_item_id', 'goods_receipt_items', 'receipt_item_id'],
        ['stock_movements', 'goods_issue_item_id', 'goods_issue_items', 'goods_issue_item_id'],
        ['stock_movements', 'reversal_of_movement_id', 'stock_movements', 'movement_id'],
    ];

    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        $this->setDeleteRule('RESTRICT');
        // DDL commits individually in MySQL. Resume after a partial migration.
        $existing = DB::table('information_schema.TABLE_CONSTRAINTS')
            ->where('CONSTRAINT_SCHEMA', DB::getDatabaseName())
            ->where('CONSTRAINT_TYPE', 'CHECK')->pluck('CONSTRAINT_NAME')->all();
        foreach (self::CHECKS as [$table, $name, $expression]) {
            if (! in_array($name, $existing, true)) {
                DB::statement("ALTER TABLE $table ADD CONSTRAINT $name CHECK ($expression)");
            }
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }
        foreach (array_reverse(self::CHECKS) as [$table, $name]) {
            DB::statement("ALTER TABLE $table DROP CHECK $name");
        }
        $this->setDeleteRule('SET NULL');
    }

    private function setDeleteRule(string $rule): void
    {
        foreach (self::SOURCES as [$table, $column, $parent, $key]) {
            $base = $table.'_'.$column;
            $old = $base.($rule === 'RESTRICT' ? '_foreign' : '_source_fk');
            $new = $base.($rule === 'RESTRICT' ? '_source_fk' : '_foreign');
            $exists = DB::table('information_schema.REFERENTIAL_CONSTRAINTS')
                ->where('CONSTRAINT_SCHEMA', DB::getDatabaseName())->where('CONSTRAINT_NAME', $old)->exists();
            if ($exists) {
                DB::statement("ALTER TABLE $table DROP FOREIGN KEY $old, ADD CONSTRAINT $new FOREIGN KEY ($column) REFERENCES $parent ($key) ON DELETE $rule");
            }
        }
    }
};
