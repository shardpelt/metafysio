<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_lines', function (Blueprint $table) {
            $table->id();
            // Null is the booker, or the app by itself.
            $table->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('action');
            $table->text('address')->nullable();
            // No foreign key: the line stays when what it is about is removed.
            $table->string('subject_type')->nullable();
            // A UUID, or the number of a login.
            $table->string('subject_id', 36)->nullable()->index();
            $table->jsonb('fields')->nullable();
            $table->timestampTz('created_at');
        });

        DB::statement('alter table audit_lines add constraint audit_lines_about_something check (address is not null or subject_id is not null)');
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_lines');
    }
};
