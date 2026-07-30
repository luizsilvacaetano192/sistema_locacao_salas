<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('checkout_checklists', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('booking_occurrence_id')->unique()->constrained('booking_occurrences')->cascadeOnDelete();
            $table->json('items');
            $table->text('notes')->nullable();
            $table->timestampTz('completed_at');
            $table->timestampsTz();
        });

        Schema::create('feedback', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('booking_occurrence_id')->unique()->constrained('booking_occurrences')->cascadeOnDelete();
            $table->foreignUlid('user_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->timestamps();
        });

        Schema::create('whatsapp_messages', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('booking_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('recipient', 20);
            $table->string('template_name');
            $table->string('provider_message_id')->nullable()->unique();
            $table->string('status', 30)->default('queued')->index();
            $table->json('payload')->nullable();
            $table->json('response')->nullable();
            $table->timestampTz('sent_at')->nullable();
            $table->timestampTz('delivered_at')->nullable();
            $table->timestampTz('read_at')->nullable();
            $table->timestampTz('failed_at')->nullable();
            $table->timestampsTz();
        });

        Schema::create('webhook_events', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('provider', 30)->index();
            $table->string('event_key')->unique();
            $table->json('payload');
            $table->string('status', 30)->default('received')->index();
            $table->timestampTz('processed_at')->nullable();
            $table->text('error_message')->nullable();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_events');
        Schema::dropIfExists('whatsapp_messages');
        Schema::dropIfExists('feedback');
        Schema::dropIfExists('checkout_checklists');
    }
};
