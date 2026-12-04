<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bank_accounts', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('provider', 32)->default('saman');
            $table->string('label', 120);
            $table->string('destination_last4', 4)->nullable();
            $table->boolean('is_active')->default(false)->index();
            $table->timestamps();
        });

        Schema::create('payment_intents', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('bank_account_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('amount_rial')->comment('Integer amount in Iranian rial (IRR); includes any disclosed uniqueness offset.');
            $table->string('status', 24)->default('reserved')->index();
            $table->timestamp('expires_at')->index();
            $table->timestamp('quarantine_until')->nullable()->index();
            $table->timestamp('matched_at')->nullable();
            $table->timestamps();
            $table->index(['order_id', 'status']);
            $table->index(['bank_account_id', 'status', 'expires_at']);
        });

        Schema::create('amount_reservations', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('bank_account_id')->constrained()->restrictOnDelete();
            $table->foreignId('payment_intent_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('amount_rial')->comment('Integer amount in Iranian rial (IRR); active reservations only.');
            $table->timestamp('quarantine_until')->index();
            $table->timestamps();
            $table->unique(['bank_account_id', 'amount_rial'], 'amount_reservations_destination_amount_uq');
            $table->index(['bank_account_id', 'quarantine_until']);
        });

        Schema::create('bank_transactions', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('bank_account_id')->constrained()->restrictOnDelete();
            $table->string('bank_reference', 190);
            $table->unsignedBigInteger('amount_rial')->comment('Integer amount in Iranian rial (IRR).');
            $table->timestamp('occurred_at');
            $table->string('destination_last4', 4)->nullable();
            $table->string('source_hash', 64)->nullable();
            $table->timestamps();
            $table->unique(['bank_account_id', 'bank_reference'], 'bank_transactions_account_reference_uq');
            $table->index(['bank_account_id', 'amount_rial', 'occurred_at'], 'bank_transactions_match_idx');
        });

        Schema::create('payment_matches', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->foreignId('bank_transaction_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('payment_intent_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('matched_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('matched_at');
            $table->string('match_method', 24);
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event', 120);
            $table->string('subject_type', 120)->nullable();
            $table->string('subject_id', 80)->nullable();
            $table->json('metadata')->nullable();
            $table->string('request_id', 80)->nullable()->index();
            $table->timestamp('occurred_at')->index();
            $table->index(['subject_type', 'subject_id', 'occurred_at']);
        });

        Schema::create('outbox_messages', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->uuid('message_id')->unique();
            $table->string('event_type', 120);
            $table->string('aggregate_type', 120);
            $table->string('aggregate_id', 80);
            $table->json('payload');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('available_at')->index();
            $table->timestamp('processed_at')->nullable()->index();
            $table->timestamp('failed_at')->nullable();
            $table->timestamps();
            $table->index(['processed_at', 'available_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('outbox_messages');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('payment_matches');
        Schema::dropIfExists('bank_transactions');
        Schema::dropIfExists('amount_reservations');
        Schema::dropIfExists('payment_intents');
        Schema::dropIfExists('bank_accounts');
    }
};
