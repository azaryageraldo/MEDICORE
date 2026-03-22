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
        // Alter status column to allow 'pending' and 'refunded'
        DB::statement("ALTER TABLE billings MODIFY COLUMN status VARCHAR(50) DEFAULT 'unpaid'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("ALTER TABLE billings MODIFY COLUMN status ENUM('unpaid', 'partial', 'paid') DEFAULT 'unpaid'");
    }
};
