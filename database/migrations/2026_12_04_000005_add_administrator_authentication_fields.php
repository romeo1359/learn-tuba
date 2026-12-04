<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('password')->nullable()->after('phone');
            $table->text('totp_secret')->nullable()->after('password');
            $table->text('recovery_codes')->nullable()->after('totp_secret');
            $table->timestamp('totp_enabled_at')->nullable()->after('recovery_codes');
            $table->unsignedBigInteger('totp_last_used_step')->nullable()->after('totp_enabled_at');
            $table->unsignedSmallInteger('auth_version')->default(1)->after('totp_last_used_step');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['password', 'totp_secret', 'recovery_codes', 'totp_enabled_at', 'totp_last_used_step', 'auth_version']);
        });
    }
};
