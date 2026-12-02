<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_badges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('code', 40);                       // material | milestone_1 | milestone_5 ...
            $table->unsignedBigInteger('ref_id')->default(0); // id materi (0 untuk badge tonggak)
            $table->string('title');
            $table->string('description')->nullable();
            $table->timestamp('awarded_at');
            $table->timestamps();

            $table->unique(['user_id', 'code', 'ref_id']);
        });

        // Item yang DIPILIH pengguna untuk masuk portofolio. Tidak pernah terisi otomatis.
        Schema::create('portfolio_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('source', ['badge', 'certificate', 'project']);
            $table->unsignedBigInteger('source_id');
            $table->boolean('is_public')->default(false);
            $table->timestamps();

            $table->unique(['user_id', 'source', 'source_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('portfolio_entries');
        Schema::dropIfExists('user_badges');
    }
};
