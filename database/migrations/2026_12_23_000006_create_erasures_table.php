<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Only ids: enough to erase the same again from a restored backup. No foreign key to what is gone.
        Schema::create('erasures', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('patient_id')->unique();
            $table->jsonb('appointment_ids');
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->timestampTz('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('erasures');
    }
};
