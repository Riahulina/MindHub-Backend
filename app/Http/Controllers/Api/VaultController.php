<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\UserSecuritySetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Private Vault: dokumen pribadi terenkripsi (AES lewat APP_KEY Laravel).
 *
 * - Akses butuh "sesi vault" singkat yang dibuka dengan password ATAU kunci biometrik perangkat.
 * - Sesi terikat ke token login yang sedang dipakai, jadi token curian tanpa password tidak cukup.
 * - Vault TIDAK terhubung ke AI Assistant atau fitur lain.
 * - Isi dokumen, password, dan kunci biometrik tidak pernah masuk log.
 */
class VaultController extends Controller
{
    // ---------- pengaturan & sesi ----------

    public function settings(Request $request)
    {
        $s = $request->user()->securitySetting;

        return [
            'biometric_enabled' => (bool) ($s?->biometric_enabled && $s?->biometric_secret_hash),
            'unlocked' => Cache::has($this->sessionKey($request)),
        ];
    }

    public function unlock(Request $request)
    {
        $data = $request->validate([
            'password' => ['nullable', 'string', 'max:200', 'required_without:biometric_secret'],
            'biometric_secret' => ['nullable', 'string', 'max:200', 'required_without:password'],
        ]);

        $user = $request->user();
        $limiterKey = 'vault-unlock:' . $user->id;
        $dayKey = 'vault-fail-day:' . $user->id;
        $lockKey = 'vault-daylock:' . $user->id;

        if (Cache::has($lockKey)) {
            return response()->json(['message' => 'Vault dikunci 1 jam karena terlalu banyak percobaan salah.'], 429);
        }

        if (RateLimiter::tooManyAttempts($limiterKey, 5)) {
            $wait = (int) ceil(RateLimiter::availableIn($limiterKey) / 60);

            return response()->json(['message' => "Terlalu banyak percobaan. Coba lagi dalam {$wait} menit."], 429);
        }

        $ok = false;
        if (! empty($data['password'])) {
            $ok = Hash::check($data['password'], $user->password);
        } elseif (! empty($data['biometric_secret'])) {
            $s = $user->securitySetting;
            $ok = $s && $s->biometric_enabled && $s->biometric_secret_hash
                && hash_equals($s->biometric_secret_hash, hash('sha256', $data['biometric_secret']));
        }

        if (! $ok) {
            RateLimiter::hit($limiterKey, 600);
            Cache::add($dayKey, 0, now()->addDay());
            if ((int) Cache::increment($dayKey) >= 10) {
                Cache::put($lockKey, true, now()->addHour());
                Cache::forget($dayKey);
                AuditLog::record('vault.locked_out', $user->id, $request);
            }
            AuditLog::record('vault.unlock_failed', $user->id, $request, ['method' => empty($data['password']) ? 'biometric' : 'password']);

            return response()->json(['message' => empty($data['password']) ? 'Verifikasi biometrik ditolak. Gunakan password.' : 'Password salah.'], 422);
        }

        RateLimiter::clear($limiterKey);
        Cache::forget($dayKey);
        $minutes = $this->sessionMinutes($user);
        Cache::put($this->sessionKey($request), true, now()->addMinutes($minutes));
        AuditLog::record('vault.unlocked', $user->id, $request, ['method' => empty($data['password']) ? 'biometric' : 'password']);

        return ['unlocked' => true, 'expires_in' => $minutes * 60];
    }

    public function lock(Request $request)
    {
        Cache::forget($this->sessionKey($request));

        return response()->noContent();
    }

    /** Aktifkan biometrik: butuh password. Mengembalikan kunci acak SEKALI untuk disimpan di Keystore HP. */
    public function enableBiometric(Request $request)
    {
        $data = $request->validate(['password' => ['required', 'string', 'max:200']]);
        $user = $request->user();

        abort_unless(Hash::check($data['password'], $user->password), 422, 'Password salah.');

        $secret = Str::random(48);
        UserSecuritySetting::updateOrCreate(
            ['user_id' => $user->id],
            ['biometric_enabled' => true, 'biometric_secret_hash' => hash('sha256', $secret)],
        );
        AuditLog::record('security.biometric_enabled', $user->id, $request);

        return ['secret' => $secret];
    }

    public function disableBiometric(Request $request)
    {
        $data = $request->validate(['password' => ['required', 'string', 'max:200']]);
        $user = $request->user();

        abort_unless(Hash::check($data['password'], $user->password), 422, 'Password salah.');

        UserSecuritySetting::where('user_id', $user->id)->update(['biometric_enabled' => false, 'biometric_secret_hash' => null]);
        AuditLog::record('security.biometric_disabled', $user->id, $request);

        return response()->noContent();
    }

    // ---------- berkas ----------

    public function index(Request $request)
    {
        if ($r = $this->locked($request)) {
            return $r;
        }

        return $request->user()->vaultFiles()
            ->latest('id')
            ->get(['id', 'original_name', 'mime_type', 'file_size', 'created_at']);
    }

    public function store(Request $request)
    {
        if ($r = $this->locked($request)) {
            return $r;
        }

        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:' . implode(',', config('mindhub.vault_mimes')), 'max:' . config('mindhub.vault_max_kb', 10240)],
        ]);

        $user = $request->user();
        abort_if($user->vaultFiles()->count() >= (int) config('mindhub.vault_max_files', 100), 422, 'Vault penuh. Hapus beberapa dokumen dulu.');

        $file = $data['file'];
        $path = 'vault/' . $user->id . '/' . Str::uuid() . '.enc';
        // Enkripsi sebelum menyentuh disk; berkas asli tidak pernah disimpan.
        Storage::disk('local')->put($path, Crypt::encryptString((string) file_get_contents($file->getRealPath())));

        $item = $user->vaultFiles()->create([
            'original_name' => $file->getClientOriginalName(),
            'encrypted_path' => $path,
            'mime_type' => (string) $file->getMimeType(),
            'file_size' => $file->getSize(),
            'encryption_version' => 1,
        ]);
        AuditLog::record('vault.file_added', $user->id, $request, ['file_id' => $item->id]);

        return response()->json($item->only(['id', 'original_name', 'mime_type', 'file_size', 'created_at']), 201);
    }

    public function download(Request $request, int $id)
    {
        if ($r = $this->locked($request)) {
            return $r;
        }

        $item = $request->user()->vaultFiles()->findOrFail($id);
        abort_unless(Storage::disk('local')->exists($item->encrypted_path), 404, 'Berkas tidak ditemukan.');

        $plain = Crypt::decryptString(Storage::disk('local')->get($item->encrypted_path));
        AuditLog::record('vault.file_opened', $request->user()->id, $request, ['file_id' => $item->id]);

        return response()->streamDownload(
            function () use ($plain) {
                echo $plain;
            },
            $item->original_name,
            ['Content-Type' => $item->mime_type, 'Cache-Control' => 'no-store'],
        );
    }

    public function destroy(Request $request, int $id)
    {
        if ($r = $this->locked($request)) {
            return $r;
        }

        $item = $request->user()->vaultFiles()->findOrFail($id);
        Storage::disk('local')->delete($item->encrypted_path);
        $item->delete();
        AuditLog::record('vault.file_deleted', $request->user()->id, $request, ['file_id' => $id]);

        return response()->noContent();
    }

    // ---------- bantu ----------

    private function sessionKey(Request $request): string
    {
        $token = $request->user()->currentAccessToken();

        return 'vault-session:' . ($token->id ?? 'u' . $request->user()->id);
    }

    private function sessionMinutes($user): int
    {
        $reauth = $user->securitySetting?->vault_reauth_enabled ?? true;

        return $reauth ? (int) config('mindhub.vault_session_minutes', 10) : 60;
    }

    /** 423 Locked bila sesi vault belum dibuka / sudah habis. */
    private function locked(Request $request)
    {
        if (Cache::has($this->sessionKey($request))) {
            return null;
        }

        return response()->json(['message' => 'Vault terkunci. Buka kunci dulu.'], 423);
    }
}
