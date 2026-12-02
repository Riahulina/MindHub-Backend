<?php

namespace App\Services;

use App\Models\DeviceToken;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Push notification lewat Firebase Cloud Messaging (HTTP v1), tanpa paket tambahan.
 * Butuh berkas service account Firebase di storage/app/firebase-service-account.json
 * (atau jalur lain lewat FCM_CREDENTIALS di .env). Kalau berkas tidak ada, push dilewati diam-diam.
 */
class Push
{
    /**
     * Kirim setelah respons ke pengguna dikirim, supaya permintaan tidak menunggu Google.
     *
     * @param array<int> $userIds
     */
    public static function later(array $userIds, string $title, ?string $body, array $data = []): void
    {
        $userIds = array_values(array_unique(array_map('intval', $userIds)));
        if (empty($userIds) || ! self::credentials()) {
            return;
        }

        dispatch(function () use ($userIds, $title, $body, $data) {
            self::send($userIds, $title, $body, $data);
        })->afterResponse();
    }

    /** @param array<int> $userIds */
    public static function send(array $userIds, string $title, ?string $body, array $data = []): void
    {
        try {
            $creds = self::credentials();
            $tokens = DeviceToken::whereIn('user_id', $userIds)->get();
            if (! $creds) {
                Log::warning('push.skipped', ['reason' => 'berkas kunci Firebase tidak ditemukan/tidak valid']);

                return;
            }
            if ($tokens->isEmpty()) {
                Log::info('push.skipped', ['reason' => 'pengguna belum punya token perangkat', 'users' => $userIds]);

                return;
            }
            $access = self::accessToken($creds);
            if (! $access) {
                Log::warning('push.skipped', ['reason' => 'gagal mengambil access token Google']);

                return;
            }

            // FCM mewajibkan semua nilai data bertipe string.
            $strData = array_map(fn($v) => (string) $v, array_filter($data, fn($v) => $v !== null && ! is_array($v)));
            $url = "https://fcm.googleapis.com/v1/projects/{$creds['project_id']}/messages:send";

            foreach ($tokens as $t) {
                $res = Http::withToken($access)->timeout(8)->post($url, ['message' => [
                    'token' => $t->token,
                    'notification' => ['title' => mb_substr($title, 0, 100), 'body' => mb_substr((string) $body, 0, 200)],
                    'data' => (object) $strData,
                    'android' => ['priority' => 'HIGH'],
                ]]);

                if ($res->failed()) {
                    $status = $res->json('error.status');
                    // Token sudah tidak berlaku (aplikasi dihapus / token kedaluwarsa): buang.
                    if (in_array($status, ['NOT_FOUND', 'UNREGISTERED'], true)) {
                        $t->delete();
                    } else {
                        Log::warning('push.failed', ['status' => $res->status(), 'error' => $status, 'message' => $res->json('error.message')]);
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::warning('push.exception', ['error' => $e->getMessage()]);
        }
    }

    private static function credentials(): ?array
    {
        static $cache = false;
        if ($cache !== false) {
            return $cache;
        }
        $path = config('mindhub.fcm_credentials') ?: env('FCM_CREDENTIALS') ?: storage_path('app/firebase-service-account.json');
        $json = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;

        return $cache = (is_array($json) && ! empty($json['private_key']) && ! empty($json['client_email']) && ! empty($json['project_id'])) ? $json : null;
    }

    /** Token OAuth2 untuk FCM, dibuat dari service account (JWT RS256) dan di-cache ~50 menit. */
    private static function accessToken(array $creds): ?string
    {
        return Cache::remember('fcm-access-token', 3000, function () use ($creds) {
            $b64 = fn(string $s) => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
            $now = time();
            $unsigned = $b64(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])) . '.' . $b64(json_encode([
                'iss' => $creds['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => 'https://oauth2.googleapis.com/token',
                'iat' => $now,
                'exp' => $now + 3600,
            ]));
            $signature = '';
            if (! openssl_sign($unsigned, $signature, $creds['private_key'], OPENSSL_ALGO_SHA256)) {
                return null;
            }

            $res = Http::asForm()->timeout(8)->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $unsigned . '.' . $b64($signature),
            ]);

            return $res->successful() ? $res->json('access_token') : null;
        });
    }
}
