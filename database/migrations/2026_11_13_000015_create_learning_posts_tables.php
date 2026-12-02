<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('learning_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('field_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('post_type', ['material', 'tutorial', 'reference', 'project']);
            $table->string('title');
            $table->longText('content');
            $table->enum('status', ['draft', 'published', 'hidden'])->default('published');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'published_at']);
            $table->index(['field_id', 'post_type']);
        });

        Schema::create('learning_post_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_post_id')->constrained()->cascadeOnDelete();
            $table->string('file_path');
            $table->string('file_name');
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('file_size');
            $table->timestamps();
        });

        Schema::create('learning_post_likes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['learning_post_id', 'user_id']);
        });

        Schema::create('post_bookmarks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['learning_post_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_bookmarks');
        Schema::dropIfExists('learning_post_likes');
        Schema::dropIfExists('learning_post_attachments');
        Schema::dropIfExists('learning_posts');
    }
};
