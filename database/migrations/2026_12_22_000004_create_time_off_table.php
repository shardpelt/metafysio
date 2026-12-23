<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('time_off', function (Blueprint $table) {
            $table->uuid('id')->primary();
            // Empty is everyone.
            $table->foreignId('practitioner_id')->nullable()->constrained('users');
            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at');
            $table->string('note')->nullable();
            $table->timestampsTz();
        });

        DB::statement('ALTER TABLE time_off ADD CONSTRAINT time_off_is_possible CHECK (ends_at > starts_at)');
    }

    public function down(): void
    {
        Schema::dropIfExists('time_off');
    }
};
