<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('message_attachments', function (Blueprint $table) {
            // Terisi saat berkas dihapus dari server (sudah diunduh penerima atau kedaluwarsa).
            $table->timestamp('file_deleted_at')->nullable()->after('file_size');
        });
    }

    public function down(): void
    {
        Schema::table('message_attachments', function (Blueprint $table) {
            $table->dropColumn('file_deleted_at');
        });
    }
};
