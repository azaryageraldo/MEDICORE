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
        // Change enum to string so we can accommodate 'farmasi', 'admin', 'kasir', etc.
        DB::statement("ALTER TABLE users MODIFY COLUMN role VARCHAR(50) DEFAULT 'admin_rs'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Changing back to original enum
        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('super_admin', 'admin_rs', 'doctor', 'nurse', 'cashier') DEFAULT 'admin_rs'");
    }
};
