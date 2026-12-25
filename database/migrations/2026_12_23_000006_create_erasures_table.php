<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Only ids: enough to erase the same again from a restored backup. No foreign key, neither to what is gone
        // nor to who erased it: the backup may be older than their login, and would then refuse the whole list.
        Schema::create('erasures', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('patient_id')->unique();
            $table->jsonb('appointment_ids');
            $table->foreignId('user_id');
            $table->timestampTz('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('erasures');
    }
};
