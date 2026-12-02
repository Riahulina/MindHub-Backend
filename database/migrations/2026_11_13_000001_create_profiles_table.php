<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profiles', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $table->string('username', 50)->unique();
            $table->text('bio')->nullable();
            $table->string('university')->nullable();
            $table->string('major')->nullable();
            $table->unsignedTinyInteger('semester')->nullable();
            $table->string('avatar_path')->nullable();
            $table->enum('profile_visibility', ['public', 'members', 'private'])->default('public');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profiles');
    }
};
