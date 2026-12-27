<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Only ids: enough to erase the same again from a restored backup. No foreign key, neither to what is gone
        // nor to who erased it: the backup may be older than their login, and would then refuse the whole list.
        Schema::create('erasures', function (Blueprint $table) {
            $table->uuid('id')->primary();
            // One of the two: a whole dossier, or one episode that was removed from it.
            $table->uuid('patient_id')->nullable()->unique();
            $table->uuid('episode_id')->nullable()->unique();
            $table->jsonb('appointment_ids');
            $table->foreignId('user_id');
            $table->timestampTz('created_at');
        });

        DB::statement('alter table erasures add constraint erasures_of_one_thing check (num_nonnulls(patient_id, episode_id) = 1)');
    }

    public function down(): void
    {
        Schema::dropIfExists('erasures');
    }
};
