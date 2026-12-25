<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('service_id')->constrained();
            $table->foreignId('practitioner_id')->constrained('users');
            $table->timestampTz('starts_at')->index();
            $table->timestampTz('ends_at');
            $table->string('status', 20);
            $table->decimal('price', 8, 2)->nullable();
            $table->string('name');
            $table->date('date_of_birth')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('guardian_name')->nullable();
            $table->string('guardian_phone', 40)->nullable();
            $table->text('answers')->nullable();
            $table->string('locale', 12);
            $table->string('campaign', 40)->nullable();
            $table->boolean('awaits_cancel_mail')->default(false);
            $table->timestampTz('mail_failed_at')->nullable();
            $table->timestampTz('reminded_at')->nullable();
            $table->timestampsTz();
        });

        // Comes with PostgreSQL. It lets the second rule compare who treats next to the time.
        Schema::ensureExtensionExists('btree_gist');

        // An empty stretch overlaps nothing, so the second rule needs the first.
        DB::statement('ALTER TABLE appointments ADD CONSTRAINT appointments_are_possible CHECK (ends_at > starts_at)');
        DB::statement("ALTER TABLE appointments ADD CONSTRAINT appointments_do_not_overlap EXCLUDE USING gist (practitioner_id WITH =, tstzrange(starts_at, ends_at) WITH &&) WHERE (status <> 'cancelled')");
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
