<?php

namespace App\Services;

use App\Events\UserRealtimeEvent;
use Illuminate\Support\Facades\Log;

class Realtime
{
    /**
     * Kirim sinyal realtime ke satu pengguna. Tidak pernah melempar galat:
     * kalau server Reverb mati, aplikasi tetap jalan (klien punya polling cadangan).
     */
    public static function emit(int $userId, string $name, array $payload = []): void
    {
        try {
            event(new UserRealtimeEvent($userId, $name, $payload));
        } catch (\Throwable $e) {
            Log::debug('realtime.emit_failed', ['event' => $name, 'error' => $e->getMessage()]);
        }
    }
}
