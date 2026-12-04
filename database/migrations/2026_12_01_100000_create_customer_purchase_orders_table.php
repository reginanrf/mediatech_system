<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Customer Purchase Order (PO yang diterima dari customer sebagai bukti persetujuan sebelum SO dibuat).
 *
 * Sumber kolom: prototype v11 (customerPOs: number, quotationId, date, attachment, notes) dan
 * handover §4.2. Tabel ini BELUM ada di ERD v6 -> [TIDAK TERCANTUM DI REFERENSI — PERLU KONFIRMASI]
 * dengan tim (ERD/MIGRATION_INDEX perlu ditambah).
 *
 * Keputusan desain:
 *  - Customer diambil dari quotation (tidak disimpan ulang).
 *  - Hubungan ke Sales Order TIDAK disimpan sebagai kolom; diturunkan dari quotation_id
 *    (SO unik per quotation), sehingga status "Linked to SO" tidak bisa tidak sinkron.
 *  - Lampiran disimpan di disk privat (bukan public); prototype hanya menyimulasikan nama file.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_purchase_orders', function (Blueprint $table) {
            $table->bigIncrements('customer_po_id');
            $table->string('po_number', 120);
            $table->unsignedBigInteger('quotation_id');
            $table->date('received_date');
            $table->string('attachment_path', 500);
            $table->string('attachment_original_name', 255);
            $table->string('attachment_mime', 100);
            $table->unsignedInteger('attachment_size');
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
            $table->unique('po_number');
            $table->index('quotation_id');
            $table->index('received_date');
            $table->foreign('quotation_id')->references('quotation_id')->on('quotations')->restrictOnDelete();
            $table->foreign('created_by')->references('user_id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_purchase_orders');
    }
};
