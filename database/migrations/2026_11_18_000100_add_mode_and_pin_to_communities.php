<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('communities', function (Blueprint $table) {
            // open = semua anggota boleh memposting; announcement = hanya admin MIND-HUB.
            $table->string('mode', 20)->default('open')->after('description');
            $table->boolean('comments_enabled')->default(true)->after('mode');
        });

        Schema::table('posts', function (Blueprint $table) {
            $table->boolean('is_pinned')->default(false)->after('status');
            $table->timestamp('pinned_at')->nullable()->after('is_pinned');
            $table->index(['community_id', 'is_pinned']);
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropIndex(['community_id', 'is_pinned']);
            $table->dropColumn(['is_pinned', 'pinned_at']);
        });
        Schema::table('communities', function (Blueprint $table) {
            $table->dropColumn(['mode', 'comments_enabled']);
        });
    }
};
