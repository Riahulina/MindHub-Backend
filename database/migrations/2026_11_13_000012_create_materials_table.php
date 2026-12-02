<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('materials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('field_id')->constrained()->cascadeOnDelete();
            $table->foreignId('roadmap_step_id')->nullable()->constrained('roadmap_steps')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('source_type', ['official', 'sharing'])->default('sharing');
            $table->string('title');
            $table->text('description')->nullable();
            $table->enum('content_type', ['article', 'video', 'link', 'file', 'exercise', 'project'])->default('article');
            $table->string('file_path')->nullable();
            $table->string('external_url', 2048)->nullable();
            $table->enum('moderation_status', ['pending', 'approved', 'rejected'])->default('approved');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['field_id', 'source_type', 'moderation_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('materials');
    }
};
