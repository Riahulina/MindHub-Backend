<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Comment;
use App\Models\Community;
use App\Models\LearningPost;
use App\Models\Message;
use App\Models\Post;
use App\Models\Report;
use App\Models\User;
use App\Models\UserSecuritySetting;
use App\Models\VaultFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Panel admin versi web (kontrol penuh). Semua halaman di belakang middleware auth + admin;
 * setiap aksi tulis dicatat di audit_logs dengan sumber "web".
 */
class AdminWebController extends Controller
{
    // ------------------------------------------------------------ login / logout

    public function showLogin()
    {
        if (Auth::check() && Auth::user()->isAdmin()) {
            return redirect('/admin');
        }

        return view('admin.login');
    }

    public function login(Request $request)
    {
        $c = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        $user = User::where('email', $c['email'])->first();

        $ok = $user && $user->isAdmin() && $user->isActive() && Hash::check($c['password'], $user->password);
        if (! $ok) {
            AuditLog::record('admin.web_login_failed', $user?->id, $request, ['email' => $c['email']]);

            return back()->withErrors(['email' => 'Email atau password salah, atau akun ini bukan admin.'])->onlyInput('email');
        }

        Auth::login($user);
        $request->session()->regenerate();
        AuditLog::record('admin.web_login', $user->id, $request);

        return redirect()->intended('/admin');
    }

    public function logout(Request $request)
    {
        AuditLog::record('admin.web_logout', $request->user()->id, $request);
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/admin/login');
    }

    // ------------------------------------------------------------ dashboard

    public function dashboard()
    {
        $stats = [
            'Pengguna' => User::count(),
            'Akun terblokir' => User::whereNotNull('login_blocked_at')->count(),
            'Laporan menunggu' => Report::where('status', 'pending')->count(),
            'Komunitas' => Community::count(),
            'Postingan' => Post::count(),
            'Pesan chat' => Message::count(),
            'Berkas Vault' => VaultFile::count(),
            'Login gagal (24 jam)' => AuditLog::where('event', 'auth.login_failed')->where('created_at', '>=', now()->subDay())->count(),
        ];

        $recent = AuditLog::with('user:id,name,email')->latest('id')->limit(10)->get();

        return view('admin.dashboard', compact('stats', 'recent'));
    }

    // ------------------------------------------------------------ pengguna

    public function users(Request $request)
    {
        $f = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['active', 'suspended', 'inactive'])],
            'role' => ['nullable', Rule::in(['user', 'admin'])],
            'blocked' => ['nullable', 'in:1'],
        ]);

        $users = User::query()
            ->when($f['q'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w->where('name', 'like', "%$v%")->orWhere('email', 'like', "%$v%")))
            ->when($f['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($f['role'] ?? null, fn ($q, $v) => $q->where('role', $v))
            ->when($f['blocked'] ?? null, fn ($q) => $q->whereNotNull('login_blocked_at'))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.users', ['users' => $users, 'f' => $f]);
    }

    public function userStatus(Request $request, User $user)
    {
        $data = $request->validate(['status' => ['required', Rule::in(['active', 'suspended', 'inactive'])]]);
        abort_if($user->id === $request->user()->id, 422, 'Tidak dapat mengubah status akunmu sendiri.');

        $user->forceFill(['status' => $data['status']])->save();
        if ($data['status'] !== 'active') {
            $user->tokens()->delete(); // putuskan semua sesi mobile
        }
        AuditLog::record('admin.user_status_changed', $request->user()->id, $request, ['target_user_id' => $user->id, 'status' => $data['status'], 'source' => 'web']);

        return back()->with('ok', "Status {$user->email} menjadi {$data['status']}.");
    }

    public function userRole(Request $request, User $user)
    {
        $data = $request->validate(['role' => ['required', Rule::in(['user', 'admin'])]]);
        abort_if($user->id === $request->user()->id, 422, 'Tidak dapat mengubah role akunmu sendiri.');

        $user->forceFill(['role' => $data['role']])->save();
        AuditLog::record('admin.user_role_changed', $request->user()->id, $request, ['target_user_id' => $user->id, 'role' => $data['role'], 'source' => 'web']);

        return back()->with('ok', "Role {$user->email} menjadi {$data['role']}.");
    }

    public function userUnblock(Request $request, User $user)
    {
        $this->doUnblock($request, $user);

        return back()->with('ok', "Blokir {$user->email} dibuka.");
    }

    private function doUnblock(Request $request, User $user): void
    {
        $user->forceFill(['login_blocked_at' => null, 'failed_login_count' => 0, 'last_failed_login_at' => null])->save();
        $hash = AuthController::emailHash($user->email);
        Cache::forget("login-fail:{$hash}");
        Cache::forget("login-cool:{$hash}");
        AuditLog::record('admin.user_unblocked', $request->user()->id, $request, ['target_user_id' => $user->id, 'source' => 'web']);
    }

    // ------------------------------------------------------------ laporan

    public function reports(Request $request)
    {
        $status = $request->query('status', 'pending');
        abort_unless(in_array($status, ['pending', 'reviewed', 'resolved', 'dismissed'], true), 422);

        $reports = Report::with(['reporter:id,name,email', 'handler:id,name'])
            ->where('status', $status)
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.reports', compact('reports', 'status'));
    }

    public function reportHandle(Request $request, Report $report)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['reviewed', 'resolved', 'dismissed'])],
            'hide_content' => ['nullable', 'boolean'],
            'unblock' => ['nullable', 'boolean'],
        ]);

        if (! empty($data['hide_content'])) {
            match ($report->target_type) {
                'post' => Post::whereKey($report->target_id)->update(['status' => 'hidden']),
                'comment' => Comment::whereKey($report->target_id)->update(['status' => 'hidden']),
                'learning_post' => LearningPost::whereKey($report->target_id)->update(['status' => 'hidden']),
                default => null,
            };
        }

        if (! empty($data['unblock']) && $report->target_type === 'user' && ($u = User::find($report->target_id))) {
            $this->doUnblock($request, $u);
        }

        $report->update(['status' => $data['status'], 'handled_by' => $request->user()->id, 'handled_at' => now()]);
        AuditLog::record('admin.report_handled', $request->user()->id, $request, ['report_id' => $report->id, 'status' => $data['status'], 'source' => 'web']);

        return back()->with('ok', 'Laporan diperbarui.');
    }

    // ------------------------------------------------------------ audit log

    public function audit(Request $request)
    {
        $f = $request->validate([
            'group' => ['nullable', Rule::in(['auth', 'vault', 'admin', 'security'])],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $term = $f['q'] ?? null;

        $logs = AuditLog::with('user:id,name,email')
            ->when($f['group'] ?? null, fn ($q, $g) => $q->where('event', 'like', $g . '.%'))
            ->when($term, fn ($q, $t) => $q->where(function ($w) use ($t) {
                $w->where('event', 'like', "%{$t}%")
                    ->orWhere('ip_address', 'like', "%{$t}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$t}%")->orWhere('email', 'like', "%{$t}%"));
            }))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.audit', ['logs' => $logs, 'f' => $f]);
    }

    // ------------------------------------------------------------ keamanan data (demo enkripsi)

    public function security(Request $request)
    {
        AuditLog::record('admin.security_page_viewed', $request->user()->id, $request, ['source' => 'web']);

        $passwords = User::orderBy('id')->limit(8)->get(['id', 'name', 'email', 'password']);

        $vault = VaultFile::with('user:id,name,email')->latest('id')->limit(8)->get()->map(function ($v) {
            $raw = Storage::disk('local')->exists($v->encrypted_path) ? Storage::disk('local')->get($v->encrypted_path) : null;

            return [
                'owner' => $v->user?->email ?? '-',
                'name' => $v->original_name,
                'mime' => $v->mime_type,
                'size' => $v->file_size,
                'path' => $v->encrypted_path,
                'cipher_len' => $raw === null ? null : strlen($raw),
                'cipher' => $raw === null ? null : substr($raw, 0, 160),
            ];
        });

        $tokens = DB::table('personal_access_tokens')
            ->leftJoin('users', 'users.id', '=', 'personal_access_tokens.tokenable_id')
            ->orderByDesc('personal_access_tokens.id')->limit(8)
            ->get(['personal_access_tokens.id', 'users.email', 'personal_access_tokens.token', 'personal_access_tokens.last_used_at', 'personal_access_tokens.created_at']);

        $bio = UserSecuritySetting::with('user:id,email')->whereNotNull('biometric_secret_hash')->limit(5)->get();

        return view('admin.security', [
            'passwords' => $passwords,
            'vault' => $vault,
            'tokens' => $tokens,
            'bio' => $bio,
            'demo' => session('demo'),
        ]);
    }

    /** Demo langsung untuk presentasi: tidak menyimpan apa pun. */
    public function securityDemo(Request $request)
    {
        $d = $request->validate(['text' => ['required', 'string', 'max:200']]);
        $enc = Crypt::encryptString($d['text']);

        return redirect('/admin/security')->with('demo', [
            'text' => $d['text'],
            'aes' => $enc,
            'back' => Crypt::decryptString($enc),
            'bcrypt' => Hash::make($d['text']),
            'sha256' => hash('sha256', $d['text']),
        ]);
    }
}
