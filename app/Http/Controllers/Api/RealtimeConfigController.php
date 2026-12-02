<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;

class RealtimeConfigController extends Controller
{
    /**
     * Alamat dan kunci PUBLIK Reverb untuk aplikasi (kunci app memang dirancang publik).
     * Rahasia (REVERB_APP_SECRET) tidak pernah dikirim.
     */
    public function show()
    {
        $app = config('reverb.apps.apps.0', []);

        if (empty($app['key'])) {
            return response()->json(['message' => 'Realtime belum diaktifkan di server.'], 503);
        }

        $o = $app['options'] ?? [];

        return [
            'app_key' => $app['key'],
            'host' => $o['host'] ?? null,
            'port' => (int) ($o['port'] ?? 8080),
            'scheme' => (($o['scheme'] ?? 'http') === 'https') ? 'wss' : 'ws',
        ];
    }
}
