<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedSmallInteger('failed_login_count')->default(0);
            $table->timestamp('last_failed_login_at')->nullable();
            // Terisi saat akun diblokir karena terlalu banyak salah password; hanya admin yang bisa membukanya.
            $table->timestamp('login_blocked_at')->nullable();
            $table->index('login_blocked_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['login_blocked_at']);
            $table->dropColumn(['failed_login_count', 'last_failed_login_at', 'login_blocked_at']);
        });
    }
};
