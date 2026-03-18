<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contracts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hospital_id')->constrained()->onDelete('cascade');
            $table->string('service_type');              // Jenis layanan
            $table->integer('duration_months');          // Durasi kontrak (bulan)
            $table->date('start_date');                  // Tanggal mulai
            $table->date('end_date');                    // Tanggal berakhir
            $table->string('document_path')->nullable(); // Upload file kontrak
            $table->text('notes')->nullable();           // Catatan kontrak
            $table->enum('status', ['active', 'expired', 'terminated'])->default('active');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contracts');
    }
};

