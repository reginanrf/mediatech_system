<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['quotation_items', 'sales_order_items'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                // Keep the product FK and its RESTRICT behavior for catalog items.
                $table->unsignedBigInteger('product_id')->nullable()->change();
                $table->string('product_code_snapshot', 191)->nullable()->change();
                $table->decimal('unit_cost_snapshot', 18, 2)->nullable()->change();
                // Do not guess the kind of any historical line.
                $table->string('item_kind_snapshot', 10)->nullable();
            });
        }

        Schema::table('invoice_items', function (Blueprint $table) {
            $table->string('product_code_snapshot', 191)->nullable()->change();
        });
    }

    public function down(): void
    {
        // Check all affected tables before issuing any DDL. Never discard manual
        // lines, invent costs/codes, or erase a recorded kind during rollback.
        foreach (['quotation_items', 'sales_order_items'] as $name) {
            if (DB::table($name)->whereNull('product_id')
                ->orWhereNull('product_code_snapshot')->orWhereNull('unit_cost_snapshot')
                ->orWhereNotNull('item_kind_snapshot')->exists()) {
                throw new RuntimeException("Rollback ditolak: {$name} sudah memakai data snapshot baru.");
            }
        }

        if (DB::table('invoice_items')->whereNull('product_code_snapshot')->exists()) {
            throw new RuntimeException('Rollback ditolak: invoice_items memiliki baris tanpa kode produk.');
        }

        Schema::table('invoice_items', function (Blueprint $table) {
            $table->string('product_code_snapshot', 191)->nullable(false)->change();
        });

        foreach (['sales_order_items', 'quotation_items'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->unsignedBigInteger('product_id')->nullable(false)->change();
                $table->string('product_code_snapshot', 191)->nullable(false)->change();
                $table->decimal('unit_cost_snapshot', 18, 2)->nullable(false)->change();
                $table->dropColumn('item_kind_snapshot');
            });
        }
    }
};
