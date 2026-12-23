<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('opening_hours', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('practitioner_id')->constrained('users');
            $table->unsignedSmallInteger('weekday');
            $table->time('opens_at');
            $table->time('closes_at');
            $table->timestampsTz();

            // Saving the week twice at the same moment can't leave everything in it double.
            $table->unique(['practitioner_id', 'weekday', 'opens_at']);
        });

        DB::statement('ALTER TABLE opening_hours ADD CONSTRAINT opening_hours_are_possible CHECK (weekday BETWEEN 1 AND 7 AND closes_at > opens_at)');
    }

    public function down(): void
    {
        Schema::dropIfExists('opening_hours');
    }
};
