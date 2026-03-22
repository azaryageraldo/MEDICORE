<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            // Add schedule id to easily link
            $table->foreignId('doctor_schedule_id')->nullable()->after('doctor_id')->constrained()->nullOnDelete();
            
            // Add poly for caching
            $table->string('poly_assigned')->nullable()->after('doctor_schedule_id');
        });

        // Change status column
        DB::statement("ALTER TABLE appointments MODIFY COLUMN status VARCHAR(50) DEFAULT 'scheduled'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropForeign(['doctor_schedule_id']);
            $table->dropColumn(['doctor_schedule_id', 'poly_assigned']);
        });

        DB::statement("ALTER TABLE appointments MODIFY COLUMN status ENUM('scheduled', 'in_progress', 'completed', 'cancelled') DEFAULT 'scheduled'");
    }
};
