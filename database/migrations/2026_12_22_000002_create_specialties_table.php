<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('specialties', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('slug')->unique();
            $table->jsonb('name');
            $table->jsonb('summary');
            $table->jsonb('body')->default('{}');
            $table->foreignUuid('service_id')->nullable()->constrained();
            $table->unsignedSmallInteger('position');
            $table->boolean('is_published')->default(false);
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('specialties');
    }
};
