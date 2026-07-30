<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('terms', function (Blueprint $table): void {
            $table->string('file_path')->nullable()->after('content');
            $table->string('original_file_name')->nullable()->after('file_path');
            $table->string('file_hash', 64)->nullable()->after('original_file_name');
            $table->foreignUlid('created_by')->nullable()->after('published_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('terms', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('created_by');
            $table->dropColumn(['file_path', 'original_file_name', 'file_hash']);
        });
    }
};
