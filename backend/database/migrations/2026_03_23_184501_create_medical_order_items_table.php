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
        Schema::create('medical_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medical_order_id')->constrained()->onDelete('cascade');
            $table->string('test_name'); // e.g. "Darah Rutin", "Rontgen Thorax"
            $table->text('notes')->nullable(); // special instruction for this test
            $table->text('result')->nullable(); // Result if any
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('medical_order_items');
    }
};
