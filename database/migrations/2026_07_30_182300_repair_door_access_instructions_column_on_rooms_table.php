<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('rooms')) {
            return;
        }

        if (Schema::hasColumn('rooms', 'door_access_instructions')) {
            return;
        }

        Schema::table('rooms', function (Blueprint $table): void {
            $table->text('door_access_instructions')->nullable();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('rooms')) {
            return;
        }

        if (! Schema::hasColumn('rooms', 'door_access_instructions')) {
            return;
        }

        Schema::table('rooms', function (Blueprint $table): void {
            $table->dropColumn('door_access_instructions');
        });
    }
};
