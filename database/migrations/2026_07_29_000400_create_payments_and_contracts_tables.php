<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('booking_id')->constrained()->cascadeOnDelete();
            $table->string('provider', 30)->default('infinitepay');
            $table->string('status', 30)->index();
            $table->decimal('amount', 12, 2);
            $table->decimal('paid_amount', 12, 2)->nullable();
            $table->char('currency', 3)->default('BRL');
            $table->text('checkout_url')->nullable();
            $table->string('provider_order_id')->unique();
            $table->string('provider_transaction_id')->nullable()->unique();
            $table->string('provider_invoice_slug')->nullable();
            $table->string('capture_method')->nullable();
            $table->unsignedTinyInteger('installments')->nullable();
            $table->text('receipt_url')->nullable();
            $table->json('payload')->nullable();
            $table->timestampTz('paid_at')->nullable();
            $table->timestampsTz();
        });

        Schema::create('contract_templates', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('name');
            $table->string('version', 30)->unique();
            $table->string('path');
            $table->boolean('is_active')->default(false)->index();
            $table->foreignUlid('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('contracts', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('contract_number', 30)->unique();
            $table->foreignUlid('booking_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignUlid('contract_template_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 30)->index();
            $table->string('generated_docx_path')->nullable();
            $table->string('generated_pdf_path')->nullable();
            $table->string('signed_pdf_path')->nullable();
            $table->char('signed_pdf_sha256', 64)->nullable();
            $table->string('signature_provider', 30)->default('govbr_portal');
            $table->json('signature_metadata')->nullable();
            $table->timestampTz('generated_at')->nullable();
            $table->timestampTz('signed_uploaded_at')->nullable();
            $table->timestampTz('approved_at')->nullable();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contracts');
        Schema::dropIfExists('contract_templates');
        Schema::dropIfExists('payments');
    }
};
