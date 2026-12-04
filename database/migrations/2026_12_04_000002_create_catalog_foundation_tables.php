<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('name', 160);
            $table->string('slug', 180)->unique();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(false)->index();
            $table->timestamps();
            $table->index(['parent_id', 'sort_order']);
        });

        Schema::create('courses', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 200);
            $table->string('slug', 220)->unique();
            $table->text('summary')->nullable();
            $table->longText('description')->nullable();
            $table->string('level', 32)->nullable();
            $table->string('cover_path', 500)->nullable();
            $table->string('status', 24)->default('draft')->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();
            $table->index(['category_id', 'status', 'published_at']);
        });

        Schema::create('lessons', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->string('title', 200);
            $table->string('slug', 220);
            $table->text('summary')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->string('status', 24)->default('draft')->index();
            $table->string('video_provider', 32)->nullable();
            $table->string('provider_reference', 190)->nullable();
            $table->timestamps();
            $table->unique(['course_id', 'slug']);
            $table->unique(['course_id', 'sort_order']);
            $table->index(['course_id', 'status', 'sort_order']);
        });

        Schema::create('lesson_assets', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 32);
            $table->string('storage_disk', 32)->default('private');
            $table->string('storage_path', 500);
            $table->string('original_name', 255)->nullable();
            $table->string('mime_type', 127);
            $table->unsignedBigInteger('size_bytes');
            $table->boolean('is_preview')->default(false)->index();
            $table->timestamps();
            $table->index(['lesson_id', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lesson_assets');
        Schema::dropIfExists('lessons');
        Schema::dropIfExists('courses');
        Schema::dropIfExists('categories');
    }
};
