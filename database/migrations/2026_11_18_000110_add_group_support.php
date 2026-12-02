<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->string('description', 300)->nullable()->after('title');
            $table->string('avatar_path')->nullable()->after('description');
            // Grup bawaan milik sebuah komunitas (tahap berikutnya); null = grup buatan pengguna.
            $table->foreignId('community_id')->nullable()->unique()->after('created_by')->constrained()->nullOnDelete();
        });

        Schema::table('conversation_participants', function (Blueprint $table) {
            $table->string('role', 20)->default('member')->after('user_id'); // owner | admin | member
        });

        // Berkas chat grup: dihapus dari server setelah SEMUA anggota lain menerimanya.
        Schema::create('message_attachment_receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('message_attachment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('received_at')->useCurrent();

            $table->unique(['message_attachment_id', 'user_id'], 'att_receipt_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('message_attachment_receipts');
        Schema::table('conversation_participants', fn (Blueprint $t) => $t->dropColumn('role'));
        Schema::table('conversations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('community_id');
            $table->dropColumn(['description', 'avatar_path']);
        });
    }
};
