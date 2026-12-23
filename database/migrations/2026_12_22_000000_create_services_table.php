<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->jsonb('name');
            $table->jsonb('description')->default('{}');
            $table->unsignedSmallInteger('minutes');
            $table->decimal('price', 8, 2)->nullable();
            $table->boolean('is_published')->default(true);
            $table->jsonb('questions');
            $table->timestampsTz();
        });

        // Who does what. A visitor can only book a service with someone who does it.
        Schema::create('practitioner_service', function (Blueprint $table) {
            $table->foreignId('practitioner_id')->constrained('users');
            $table->foreignUuid('service_id')->constrained();
            $table->primary(['service_id', 'practitioner_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('practitioner_service');
        Schema::dropIfExists('services');
    }
};
