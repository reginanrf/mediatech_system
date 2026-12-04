<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $whole = DB::getDriverName() === 'sqlite' ? 'CAST(quantity AS INTEGER)' : 'FLOOR(quantity)';
        $fractional = DB::table('quotation_items')->whereRaw("quantity <> $whole")->exists();
        if ($fractional) {
            throw new RuntimeException('Migrasi dibatalkan: terdapat quantity quotation pecahan. Periksa dan koreksi data tersebut sebelum migrasi.');
        }

        Schema::table('quotation_items', function (Blueprint $table) {
            $table->decimal('quantity', 18, 0)->change();
        });
    }

    public function down(): void
    {
        Schema::table('quotation_items', function (Blueprint $table) {
            $table->decimal('quantity', 18, 3)->change();
        });
    }
};
