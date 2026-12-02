<?php

namespace App\Services;

use App\Models\Message;
use Illuminate\Support\Facades\DB;

/**
 * Menyiarkan pesan baru otomatis dari kejadian model, tanpa mengubah controller pengirim pesan.
 * Dipanggil sekali dari AppServiceProvider::boot().
 */
class ChatObservers
{
    public static function register(): void
    {
        Message::created(function (Message $m) {
            // Tunggu transaksi selesai agar lampiran (dibuat setelah pesan) sudah tersimpan saat disiarkan.
            DB::afterCommit(fn () => ChatBroadcaster::messageCreated($m->id));
        });
    }
}
