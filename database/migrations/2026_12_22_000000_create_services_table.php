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
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
