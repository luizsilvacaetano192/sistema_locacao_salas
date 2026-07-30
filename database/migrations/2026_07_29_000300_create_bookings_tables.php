<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('booking_number', 30)->unique();
            $table->foreignUlid('user_id')->constrained()->restrictOnDelete();
            $table->foreignUlid('room_id')->constrained()->restrictOnDelete();
            $table->string('type', 30)->index();
            $table->string('status', 30)->index();
            $table->json('recurrence_rule')->nullable();
            $table->decimal('subtotal', 12, 2);
            $table->decimal('discount', 12, 2)->default(0);
            $table->decimal('total', 12, 2);
            $table->char('currency', 3)->default('BRL');
            $table->text('notes')->nullable();
            $table->timestampTz('hold_expires_at')->nullable()->index();
            $table->timestampTz('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->timestampsTz();
        });

        Schema::create('booking_occurrences', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('room_id')->constrained()->restrictOnDelete();
            $table->timestampTz('starts_at')->index();
            $table->timestampTz('ends_at')->index();
            $table->string('status', 30)->index();
            $table->decimal('price', 12, 2);
            $table->timestampTz('reminder_day_sent_at')->nullable();
            $table->timestampTz('reminder_30_minutes_sent_at')->nullable();
            $table->timestampTz('started_message_sent_at')->nullable();
            $table->timestampTz('finished_message_sent_at')->nullable();
            $table->timestampTz('cancelled_at')->nullable();
            $table->timestampsTz();
            $table->index(['room_id', 'starts_at', 'ends_at']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE EXTENSION IF NOT EXISTS btree_gist');
            DB::statement(<<<'SQL'
                ALTER TABLE booking_occurrences
                ADD CONSTRAINT booking_occurrences_no_overlap
                EXCLUDE USING gist (
                    room_id WITH =,
                    tstzrange(starts_at, ends_at, '[)') WITH &&
                )
                WHERE (status IN ('pending_payment', 'pending_contract', 'confirmed', 'in_progress'))
            SQL);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_occurrences');
        Schema::dropIfExists('bookings');
    }
};
