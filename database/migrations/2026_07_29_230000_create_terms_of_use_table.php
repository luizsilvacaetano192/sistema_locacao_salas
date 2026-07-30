<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('terms_of_use', function (Blueprint $table): void {
            $table->uuid('id')->primary();

            $table->string('title');
            $table->string('version', 50)->unique();

            $table->string('file_path');
            $table->string('original_file_name');
            $table->string('file_hash', 64);

            $table->boolean('is_active')
                ->default(false)
                ->index();

            $table->timestampTz('published_at')
                ->nullable();

            $table->char('created_by', 26)
                ->nullable();

            $table->foreign('created_by')
                ->references('id')
                ->on('users')
                ->nullOnDelete();

            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('terms_of_use');
    }
};
