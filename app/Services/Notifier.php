<?php

namespace App\Services;

use App\Models\UserNotification;

/**
 * Satu pintu untuk membuat notifikasi dalam aplikasi.
 * (Tahap berikutnya: dari sini juga dikirim siaran realtime dan push Firebase.)
 */
class Notifier
{
    /** @param int|array<int> $userIds */
    public static function send(int|array $userIds, string $type, string $title, ?string $body = null, array $data = []): void
    {
        $ids = array_values(array_unique(array_map('intval', (array) $userIds)));
        if (empty($ids)) {
            return;
        }

        $now = now();
        $json = $data ? json_encode($data) : null;

        UserNotification::insert(array_map(fn($id) => [
            'user_id' => $id,
            'type' => $type,
            'title' => mb_substr($title, 0, 250),
            'body' => $body,
            'data' => $json,
            'created_at' => $now,
        ], $ids));
    }
}
