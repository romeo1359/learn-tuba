<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('slug', 64)->unique();
            $table->string('name', 120);
            $table->timestamps();
        });

        Schema::create('permissions', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('slug', 100)->unique();
            $table->string('name', 160);
            $table->timestamps();
        });

        Schema::create('role_user', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->primary(['role_id', 'user_id']);
            $table->index(['user_id', 'role_id']);
        });

        Schema::create('permission_role', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->primary(['permission_id', 'role_id']);
            $table->index(['role_id', 'permission_id']);
        });

        Schema::create('otp_challenges', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('phone', 16)->index();
            $table->char('code_digest', 64);
            $table->timestamp('expires_at')->index();
            $table->timestamp('consumed_at')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->string('request_ip_hash', 64)->nullable()->index();
            $table->timestamps();
            $table->index(['phone', 'consumed_at', 'expires_at'], 'otp_phone_state_expiry_idx');
        });

        Schema::create('consents', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('purpose', 64);
            $table->boolean('granted');
            $table->timestamp('recorded_at');
            $table->string('source', 64)->nullable();
            $table->timestamps();
            $table->index(['user_id', 'purpose', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consents');
        Schema::dropIfExists('otp_challenges');
        Schema::dropIfExists('permission_role');
        Schema::dropIfExists('role_user');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
    }
};
