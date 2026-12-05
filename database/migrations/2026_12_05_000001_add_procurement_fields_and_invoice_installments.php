<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('supplier_purchase_orders', function (Blueprint $table) {
            $table->date('order_date')->nullable();
            $table->date('requested_delivery_date')->nullable();
            $table->text('notes')->nullable();
        });
        Schema::table('supplier_purchase_order_items', function (Blueprint $table) {
            $table->string('unit', 100)->nullable();
            $table->text('specification')->nullable();
            $table->foreignId('product_id')->nullable()->constrained('products', 'product_id')->restrictOnDelete();
        });
        Schema::table('invoices', function (Blueprint $table) {
            $table->decimal('installment_percent', 5, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('invoices', fn (Blueprint $table) => $table->dropColumn('installment_percent'));
        Schema::table('supplier_purchase_order_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('product_id');
            $table->dropColumn(['unit', 'specification']);
        });
        Schema::table('supplier_purchase_orders', fn (Blueprint $table) => $table->dropColumn(['order_date', 'requested_delivery_date', 'notes']));
    }
};
