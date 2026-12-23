<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Comes with PostgreSQL. It finds "José" for who types "jose".
        Schema::ensureExtensionExists('unaccent');

        Schema::create('patients', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->date('date_of_birth');
            $table->string('email')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('guardian_name')->nullable();
            $table->string('guardian_phone', 40)->nullable();
            $table->string('locale', 12);
            $table->timestampsTz();
        });

        // Empty until staff say who came. The database refuses to remove a patient who has appointments.
        Schema::table('appointments', function (Blueprint $table) {
            $table->foreignUuid('patient_id')->nullable()->index()->constrained();
        });
    }

    public function down(): void
    {
        Schema::dropColumns('appointments', ['patient_id']);
        Schema::dropIfExists('patients');
    }
};
