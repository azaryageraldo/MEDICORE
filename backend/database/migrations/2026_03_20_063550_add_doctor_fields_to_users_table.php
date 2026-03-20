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
        Schema::table('users', function (Blueprint $table) {
            $table->string('sub_specialization')->nullable()->after('specialization');
            $table->string('str_number')->nullable()->after('sub_specialization');
            $table->string('sip_number')->nullable()->after('str_number');
            $table->text('address')->nullable()->after('phone');
            $table->string('photo')->nullable()->after('address');
            $table->string('poly_assigned')->nullable()->after('sub_specialization');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'sub_specialization',
                'poly_assigned',
                'str_number',
                'sip_number',
                'address',
                'photo',
            ]);
        });
    }
};
