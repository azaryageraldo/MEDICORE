<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hospital_id')->constrained()->onDelete('cascade');
            $table->decimal('amount', 15, 2);            // Nominal pembayaran
            $table->text('description')->nullable();     // Deskripsi invoice
            $table->date('due_date');                    // Tanggal jatuh tempo
            $table->string('proof_path')->nullable();    // Bukti pembayaran
            $table->enum('status', ['unpaid', 'pending_verification', 'paid'])->default('unpaid');
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};

