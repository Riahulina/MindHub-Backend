<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/** Daftar akun yang diblokir karena terlalu banyak salah password, dan pembukaan blokirnya. */
class LoginBlockController extends Controller
{
    public function index()
    {
        return User::whereNotNull('login_blocked_at')
            ->orderByDesc('login_blocked_at')
            ->get(['id', 'name', 'email', 'failed_login_count', 'last_failed_login_at', 'login_blocked_at'])
            ->map(function ($u) {
                $u->last_ip = AuditLog::where('user_id', $u->id)->where('event', 'auth.login_failed')->latest('id')->value('ip_address');

                return $u;
            });
    }

    public function unblock(Request $request, User $user)
    {
        $user->forceFill(['login_blocked_at' => null, 'failed_login_count' => 0, 'last_failed_login_at' => null])->save();

        $hash = AuthController::emailHash($user->email);
        Cache::forget("login-fail:{$hash}");
        Cache::forget("login-cool:{$hash}");

        AuditLog::record('admin.user_unblocked', $request->user()->id, $request, ['target_user_id' => $user->id]);

        return response()->json(['message' => 'Blokir dibuka.']);
    }
}
