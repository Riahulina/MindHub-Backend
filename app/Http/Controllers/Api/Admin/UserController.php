<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $f = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['active', 'suspended', 'inactive'])],
            'role' => ['nullable', Rule::in(['user', 'admin'])],
        ]);

        return User::with('profile:user_id,username')
            ->when($f['q'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w->where('name', 'like', "%$v%")->orWhere('email', 'like', "%$v%")))
            ->when($f['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($f['role'] ?? null, fn ($q, $v) => $q->where('role', $v))
            ->latest()
            ->paginate(25);
    }

    /** Nonaktifkan / aktifkan akun yang melanggar aturan. */
    public function updateStatus(Request $request, User $user)
    {
        $data = $request->validate(['status' => ['required', Rule::in(['active', 'suspended', 'inactive'])]]);

        abort_if($user->id === $request->user()->id, 422, 'Tidak dapat mengubah status akunmu sendiri.');

        $user->forceFill(['status' => $data['status']])->save();

        if ($data['status'] !== 'active') {
            $user->tokens()->delete(); // putuskan semua sesi mobile
        }

        AuditLog::record('admin.user_status_changed', $request->user()->id, $request, [
            'target_user_id' => $user->id, 'status' => $data['status'],
        ]);

        return $user;
    }

    /** Ubah role (dicatat di audit log). Hanya lewat endpoint Admin ini. */
    public function updateRole(Request $request, User $user)
    {
        $data = $request->validate(['role' => ['required', Rule::in(['user', 'admin'])]]);

        abort_if($user->id === $request->user()->id, 422, 'Tidak dapat mengubah role akunmu sendiri.');

        $user->forceFill(['role' => $data['role']])->save();

        AuditLog::record('admin.user_role_changed', $request->user()->id, $request, [
            'target_user_id' => $user->id, 'role' => $data['role'],
        ]);

        return $user;
    }
}
