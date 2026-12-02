<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Teks terenkripsi (AES + base64) sekitar 1,4x lebih panjang dari aslinya, jadi kolom string 255
 * akan menolak data ("Data too long"). Kolom-kolom yang akan dienkripsi dilebarkan menjadi TEXT.
 * Aman dijalankan pada data yang sudah ada.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_conversations', fn (Blueprint $t) => $t->text('title')->nullable()->change());
        Schema::table('message_attachments', fn (Blueprint $t) => $t->text('original_name')->change());
        Schema::table('vault_files', fn (Blueprint $t) => $t->text('original_name')->change());
        Schema::table('certificates', fn (Blueprint $t) => $t->text('credential_url')->nullable()->change());
        Schema::table('portfolio_projects', function (Blueprint $t) {
            $t->text('project_url')->nullable()->change();
            $t->text('repository_url')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Sengaja kosong: mengecilkan kembali ke string(255) akan memotong data terenkripsi.
    }
};
