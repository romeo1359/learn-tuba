<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('type', 24)->index();
            $table->string('name', 200);
            $table->string('slug', 220)->unique();
            $table->unsignedBigInteger('price_rial')->comment('Integer amount in Iranian rial (IRR); never toman.');
            $table->string('status', 24)->default('draft')->index();
            $table->timestamps();
            $table->index(['type', 'status']);
        });

        Schema::create('product_lessons', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lesson_id')->constrained()->restrictOnDelete();
            $table->primary(['product_id', 'lesson_id']);
            $table->index(['lesson_id', 'product_id']);
        });

        Schema::create('product_courses', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->restrictOnDelete();
            $table->primary(['product_id', 'course_id']);
            $table->index(['course_id', 'product_id']);
        });

        Schema::create('orders', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('status', 24)->default('pending')->index();
            $table->unsignedBigInteger('subtotal_rial')->comment('Integer amount in Iranian rial (IRR).');
            $table->unsignedBigInteger('discount_rial')->default(0)->comment('Integer amount in Iranian rial (IRR).');
            $table->unsignedBigInteger('total_rial')->comment('Integer amount in Iranian rial (IRR).');
            $table->timestamp('placed_at')->nullable()->index();
            $table->timestamps();
            $table->index(['user_id', 'status', 'created_at']);
        });

        Schema::create('order_items', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_type_snapshot', 24);
            $table->string('name_snapshot', 200);
            $table->unsignedBigInteger('unit_price_rial')->comment('Integer amount in Iranian rial (IRR) at purchase time.');
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->unsignedBigInteger('line_total_rial')->comment('Integer amount in Iranian rial (IRR) at purchase time.');
            $table->json('details_snapshot')->nullable();
            $table->timestamps();
            $table->index(['order_id', 'id']);
        });

        Schema::create('order_item_lessons', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->foreignId('order_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lesson_id')->constrained()->restrictOnDelete();
            $table->primary(['order_item_id', 'lesson_id']);
            $table->index(['lesson_id', 'order_item_id']);
        });

        Schema::create('entitlements', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lesson_id')->constrained()->restrictOnDelete();
            $table->foreignId('source_order_item_id')->constrained('order_items')->restrictOnDelete();
            $table->timestamp('granted_at');
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'lesson_id']);
            $table->index(['user_id', 'revoked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('entitlements');
        Schema::dropIfExists('order_item_lessons');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('product_courses');
        Schema::dropIfExists('product_lessons');
        Schema::dropIfExists('products');
    }
};
