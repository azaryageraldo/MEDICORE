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
        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hospital_id')->constrained()->onDelete('cascade');
            $table->string('medical_record_number');
            $table->string('name');
            $table->date('dob');
            $table->enum('gender', ['male', 'female']);
            $table->text('address')->nullable();
            $table->string('phone')->nullable();
            $table->string('blood_type')->nullable();
            $table->timestamps();
            
            $table->unique(['hospital_id', 'medical_record_number']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('patients');
    }
};
