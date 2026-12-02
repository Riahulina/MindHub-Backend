<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * Tanda tangan (protokol Pusher) agar aplikasi boleh berlangganan saluran private-user.{id} miliknya sendiri.
 * Dipakai sebagai pengganti /broadcasting/auth karena aplikasi ini murni API dengan token Sanctum.
 */
class RealtimeAuthController extends Controller
{
    public function auth(Request $request)
    {
        $data = $request->validate([
            'socket_id' => ['required', 'string', 'regex:/^\d+\.\d+$/'],
            'channel_name' => ['required', 'string', 'max:100'],
        ]);

        // Hanya saluran pribadi milik sendiri.
        abort_unless($data['channel_name'] === 'private-user.' . $request->user()->id, 403, 'Saluran tidak diizinkan.');

        $key = config('broadcasting.connections.reverb.key') ?: config('reverb.apps.apps.0.key');
        $secret = config('broadcasting.connections.reverb.secret') ?: config('reverb.apps.apps.0.secret');
        abort_unless($key && $secret, 503, 'Realtime belum dikonfigurasi.');

        $signature = hash_hmac('sha256', $data['socket_id'] . ':' . $data['channel_name'], $secret);

        return ['auth' => $key . ':' . $signature];
    }
}
