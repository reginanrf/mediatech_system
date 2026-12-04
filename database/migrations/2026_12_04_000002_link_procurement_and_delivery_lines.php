<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('supplier_purchase_order_items', function (Blueprint $table) {
            $table->foreignId('so_item_id')->nullable()->constrained('sales_order_items', 'so_item_id')->restrictOnDelete();
            $table->string('kind', 10)->default('Barang');
        });
        Schema::table('goods_receipt_items', function (Blueprint $table) {
            $table->decimal('allocated_quantity', 18, 3)->default(0);
        });
        Schema::table('goods_issue_items', function (Blueprint $table) {
            $table->foreignId('source_receipt_item_id')->nullable()->constrained('goods_receipt_items', 'receipt_item_id')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('goods_receipt_items', fn (Blueprint $table) => $table->dropColumn('allocated_quantity'));
        Schema::table('goods_issue_items', fn (Blueprint $table) => $table->dropConstrainedForeignId('source_receipt_item_id'));
        Schema::table('supplier_purchase_order_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('so_item_id');
            $table->dropColumn('kind');
        });
    }
};
