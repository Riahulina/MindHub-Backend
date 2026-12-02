<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_security_settings', function (Blueprint $table) {
            // Hash (sha256) dari kunci acak yang disimpan di Keystore HP. Data biometrik tidak pernah dikirim ke server.
            $table->string('biometric_secret_hash', 64)->nullable()->after('biometric_enabled');
        });
    }

    public function down(): void
    {
        Schema::table('user_security_settings', function (Blueprint $table) {
            $table->dropColumn('biometric_secret_hash');
        });
    }
};
