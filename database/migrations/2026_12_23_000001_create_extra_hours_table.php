<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('extra_hours', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('practitioner_id')->constrained('users');
            $table->date('date');
            $table->time('opens_at');
            $table->time('closes_at');
            $table->timestampsTz();

            $table->unique(['practitioner_id', 'date', 'opens_at']);
        });

        DB::statement('ALTER TABLE extra_hours ADD CONSTRAINT extra_hours_are_possible CHECK (closes_at > opens_at)');
    }

    public function down(): void
    {
        Schema::dropIfExists('extra_hours');
    }
};
