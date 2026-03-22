<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('medicines', function (Blueprint $table) {
            $table->string('category')->nullable()->after('name');
            $table->string('unit')->nullable()->after('category'); // e.g. Strip, Tablet, Botol
            $table->integer('minimum_stock')->default(10)->after('stock');
            $table->string('batch_number')->nullable()->after('minimum_stock');
            $table->date('expired_date')->nullable()->after('batch_number');
            $table->string('supplier')->nullable()->after('expired_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('medicines', function (Blueprint $table) {
            $table->dropColumn([
                'category', 'unit', 'minimum_stock', 
                'batch_number', 'expired_date', 'supplier'
            ]);
        });
    }
};
