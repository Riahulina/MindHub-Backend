<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/**
 * Keamanan akun milik pengguna sendiri: ganti password dan kelola perangkat (token) yang sedang masuk.
 * Semua operasi hanya menyentuh token milik pengguna yang sedang login.
 */
class AccountSecurityController extends Controller
{
    /** Ganti password. Semua perangkat lain otomatis keluar (token dicabut). */
    public function changePassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $user = $request->user();

        if (! Hash::check($data['current_password'], $user->password)) {
            AuditLog::record('auth.password_change_failed', $user->id, $request);
            throw ValidationException::withMessages(['current_password' => ['Password saat ini salah.']]);
        }

        if (Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['password' => ['Password baru harus berbeda dari yang lama.']]);
        }

        $user->password = $data['password']; // di-hash otomatis lewat cast 'hashed'
        $user->save();

        $revoked = $this->revokeOthers($request);
        AuditLog::record('auth.password_changed', $user->id, $request, ['other_sessions_revoked' => $revoked]);

        return response()->json(['message' => 'Password berhasil diganti. Perangkat lain telah dikeluarkan.', 'revoked' => $revoked]);
    }

    /** Daftar perangkat yang sedang masuk. */
    public function sessions(Request $request): JsonResponse
    {
        $current = $request->user()->currentAccessToken()->id;

        $rows = $request->user()->tokens()->latest('last_used_at')->get()->map(fn ($t) => [
            'id' => $t->id,
            'name' => $t->name,
            'last_used_at' => $t->last_used_at?->toIso8601String(),
            'created_at' => $t->created_at?->toIso8601String(),
            'is_current' => $t->id === $current,
        ]);

        return response()->json(['data' => $rows]);
    }

    /** Keluarkan satu perangkat lain. Untuk perangkat ini, pakai logout. */
    public function revoke(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        abort_if($id === $user->currentAccessToken()->id, 422, 'Gunakan Keluar untuk perangkat ini.');

        $token = $user->tokens()->findOrFail($id);
        DB::table('device_tokens')->where('access_token_id', $token->id)->delete();
        $token->delete();

        AuditLog::record('auth.session_revoked', $user->id, $request, ['token_id' => $id]);

        return response()->json(['ok' => true]);
    }

    /** Keluarkan semua perangkat lain sekaligus. */
    public function revokeOtherSessions(Request $request): JsonResponse
    {
        $revoked = $this->revokeOthers($request);
        AuditLog::record('auth.sessions_revoked_all', $request->user()->id, $request, ['count' => $revoked]);

        return response()->json(['revoked' => $revoked]);
    }

    private function revokeOthers(Request $request): int
    {
        $user = $request->user();
        $keep = $user->currentAccessToken()->id;

        $ids = $user->tokens()->where('id', '!=', $keep)->pluck('id');
        DB::table('device_tokens')->whereIn('access_token_id', $ids)->delete();
        $user->tokens()->whereIn('id', $ids)->delete();

        return $ids->count();
    }
}
