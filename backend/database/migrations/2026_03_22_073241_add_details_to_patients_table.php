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
        Schema::table('patients', function (Blueprint $table) {
            $table->string('nik', 16)->nullable()->after('medical_record_number');
            $table->enum('guarantor', ['umum', 'bpjs', 'asuransi'])->default('umum')->after('blood_type');
            $table->enum('status', ['aktif', 'nonaktif', 'meninggal'])->default('aktif')->after('guarantor');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            $table->dropColumn(['nik', 'guarantor', 'status']);
        });
    }
};
