<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('questionnaires', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->jsonb('questions');
            $table->timestampsTz();
        });

        // Whoever books this service gets these questions.
        Schema::table('services', function (Blueprint $table) {
            $table->foreignUuid('questionnaire_id')->nullable()->constrained();
        });

        // One at most for an appointment. It holds the words of the questions itself, so it needs no questionnaire.
        Schema::create('intakes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('appointment_id')->unique()->constrained();
            $table->string('name');
            $table->text('answers');
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('intakes');
        Schema::dropColumns('services', ['questionnaire_id']);
        Schema::dropIfExists('questionnaires');
    }
};
