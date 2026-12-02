<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Profile;
use App\Models\User;
use App\Models\UserSecuritySetting;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'alpha_dash', 'min:3', 'max:50', 'unique:profiles,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = DB::transaction(function () use ($data) {
            // role & status TIDAK diambil dari request -> default 'user' / 'active'
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'], // di-hash otomatis lewat cast 'hashed'
            ]);

            Profile::create(['user_id' => $user->id, 'username' => $data['username']]);
            UserSecuritySetting::create(['user_id' => $user->id]);

            return $user;
        });

        AuditLog::record('auth.register', $user->id, $request);

        return response()->json([
            'user' => $user->load('profile'),
            'token' => $user->createToken($data['device_name'] ?? 'mobile')->plainTextToken,
        ], 201);
    }

    /**
     * Batas percobaan salah password (per email, dihitung di server):
     *   3-4 kali  -> tidak bisa login 1 menit
     *   5-9 kali  -> tidak bisa login 5 menit
     *   10 kali   -> akun DIBLOKIR sampai admin membukanya
     * Berlaku juga untuk email yang tidak terdaftar, supaya tidak bisa dipakai untuk mengintip siapa yang punya akun.
     */
    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $hash = self::emailHash($data['email']);
        $failKey = "login-fail:{$hash}";
        $coolKey = "login-cool:{$hash}";

        $until = (int) Cache::get($coolKey, 0);
        if ($until > time()) {
            return $this->cooldown($until - time());
        }

        $user = User::where('email', $data['email'])->first();

        if (($user && $user->login_blocked_at) || (int) Cache::get($failKey, 0) >= 10) {
            AuditLog::record('auth.login_while_blocked', $user?->id, $request);

            return $this->blocked();
        }

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            Cache::add($failKey, 0, now()->addDay());
            $count = (int) Cache::increment($failKey);
            AuditLog::record('auth.login_failed', $user?->id, $request, ['email' => $data['email'], 'attempts' => $count]);

            if ($user) {
                $user->forceFill(['failed_login_count' => $count, 'last_failed_login_at' => now()])->save();
            }

            if ($count >= 10) {
                if ($user) {
                    $user->forceFill(['login_blocked_at' => now()])->save();
                    AuditLog::record('auth.account_blocked', $user->id, $request, ['attempts' => $count]);
                }

                return $this->blocked();
            }

            $cool = $count >= 5 ? 300 : ($count >= 3 ? 60 : 0);
            if ($cool > 0) {
                Cache::put($coolKey, time() + $cool, $cool);

                return $this->cooldown($cool);
            }

            $left = 3 - $count;

            return response()->json([
                'message' => "Email atau password salah. Sisa {$left} percobaan sebelum dikunci sementara.",
            ], 422);
        }

        if (! $user->isActive()) {
            AuditLog::record('auth.login_blocked', $user->id, $request);

            return response()->json(['message' => 'Akun kamu tidak aktif. Hubungi Admin.'], 403);
        }

        Cache::forget($failKey);
        Cache::forget($coolKey);
        if ($user->failed_login_count) {
            $user->forceFill(['failed_login_count' => 0, 'last_failed_login_at' => null])->save();
        }

        AuditLog::record('auth.login', $user->id, $request);

        return response()->json([
            'user' => $user->load('profile'),
            'token' => $user->createToken($data['device_name'] ?? 'mobile')->plainTextToken,
        ]);
    }

    /**
     * Akun terblokir mengajukan pembukaan blokir. Tanpa login. Responsnya selalu sama,
     * supaya tidak bisa dipakai untuk mengecek apakah sebuah email terdaftar.
     */
    public function unblockRequest(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'message' => ['nullable', 'string', 'max:500'],
        ]);

        $user = User::where('email', $data['email'])->first();

        if ($user && $user->login_blocked_at) {
            $pending = Report::where('reporter_id', $user->id)
                ->where('target_type', 'user')->where('target_id', $user->id)
                ->where('reason', 'Minta buka blokir')->where('status', 'pending')->exists();

            if (! $pending) {
                Report::create([
                    'reporter_id' => $user->id,
                    'target_type' => 'user',
                    'target_id' => $user->id,
                    'reason' => 'Minta buka blokir',
                    'description' => $data['message'] ?? null,
                    'status' => 'pending',
                ]);
                AuditLog::record('auth.unblock_requested', $user->id, $request);
            }
        }

        return response()->json(['message' => 'Permintaan terkirim. Admin akan meninjaunya.']);
    }

    public static function emailHash(string $email): string
    {
        return sha1(Str::lower(trim($email)));
    }

    private function cooldown(int $seconds)
    {
        return response()->json([
            'message' => "Terlalu banyak percobaan. Coba lagi dalam {$seconds} detik.",
            'code' => 'login_cooldown',
            'retry_after' => $seconds,
        ], 429);
    }

    private function blocked()
    {
        return response()->json([
            'message' => 'Akunmu diblokir demi keamanan karena terlalu banyak percobaan salah.',
            'code' => 'account_blocked',
        ], 403);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        AuditLog::record('auth.logout', $request->user()->id, $request);

        return response()->json(['message' => 'Berhasil logout.']);
    }

    public function me(Request $request)
    {
        return $request->user()->load(['profile', 'fields:id,name,slug', 'securitySetting']);
    }
}
