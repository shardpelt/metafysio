<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('complaints', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('region', 20);
            $table->string('name');
            $table->boolean('is_hidden')->default(false);
            $table->timestampsTz();

            $table->unique(['region', 'name']);
        });

        Schema::create('episodes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('patient_id')->constrained();
            $table->foreignUuid('complaint_id')->constrained();
            $table->string('side', 10)->nullable();
            $table->date('opened_on');
            $table->date('closed_on')->nullable();
            $table->text('diagnosis')->nullable();
            $table->text('referral')->nullable();
            $table->unsignedSmallInteger('approved_visits')->nullable();
            $table->timestampsTz();

            $table->unique(['id', 'patient_id']);
        });

        DB::statement('alter table episodes add constraint episodes_closed_after_opened check (closed_on >= opened_on)');

        // A visit can only be part of an episode of the same patient.
        Schema::table('appointments', function (Blueprint $table) {
            $table->uuid('episode_id')->nullable()->index();
            $table->foreign(['episode_id', 'patient_id'])->references(['id', 'patient_id'])->on('episodes');
        });

        DB::statement('alter table appointments add constraint appointments_episode_has_patient check (episode_id is null or patient_id is not null)');
    }

    public function down(): void
    {
        Schema::dropColumns('appointments', ['episode_id']);
        Schema::dropIfExists('episodes');
        Schema::dropIfExists('complaints');
    }
};
