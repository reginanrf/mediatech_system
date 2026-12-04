<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier_purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->string('supplier_name');
            $table->foreignId('sales_order_id')->nullable()->constrained('sales_orders', 'sales_order_id')->restrictOnDelete();
            $table->string('status', 30)->default('Draft');
            $table->foreignId('created_by')->constrained('users', 'user_id');
            $table->timestamps();
        });
        Schema::create('supplier_purchase_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_po_id')->constrained('supplier_purchase_orders')->cascadeOnDelete();
            $table->string('description');
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('received')->default(0);
            $table->decimal('unit_cost', 18, 2);
        });
        Schema::table('goods_receipt_items', function (Blueprint $table) {
            $table->foreignId('supplier_po_item_id')->nullable()->constrained('supplier_purchase_order_items')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('goods_receipt_items', fn (Blueprint $table) => $table->dropConstrainedForeignId('supplier_po_item_id'));
        Schema::dropIfExists('supplier_purchase_order_items');
        Schema::dropIfExists('supplier_purchase_orders');
    }
};
