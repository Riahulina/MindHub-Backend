@php
    $labels = [
        'auth.register' => 'Registrasi',
        'auth.login' => 'Login berhasil',
        'auth.login_failed' => 'Login gagal',
        'auth.login_blocked' => 'Login ditolak (cooldown)',
        'auth.login_while_blocked' => 'Login saat diblokir',
        'auth.account_blocked' => 'Akun diblokir',
        'auth.unblock_requested' => 'Minta buka blokir',
        'auth.logout' => 'Logout',
        'admin.user_unblocked' => 'Admin membuka blokir',
        'admin.user_role_changed' => 'Admin mengubah role',
        'admin.user_status_changed' => 'Admin mengubah status',
        'admin.report_handled' => 'Admin menangani laporan',
        'admin.web_login' => 'Admin login (web)',
        'admin.web_login_failed' => 'Admin login gagal (web)',
        'admin.web_logout' => 'Admin logout (web)',
        'admin.security_page_viewed' => 'Admin membuka halaman keamanan',
        'admin.field_created' => 'Admin menambah bidang',
        'admin.field_updated' => 'Admin mengubah bidang',
        'admin.field_toggled' => 'Admin mengubah status bidang',
        'admin.roadmap_created' => 'Admin menambah roadmap',
        'admin.roadmap_updated' => 'Admin mengubah roadmap',
        'admin.roadmap_deleted' => 'Admin menghapus roadmap',
        'admin.material_created' => 'Admin menambah materi',
        'admin.material_updated' => 'Admin mengubah materi',
        'admin.material_deleted' => 'Admin menghapus materi',
        'security.biometric_enabled' => 'Biometrik diaktifkan',
        'security.biometric_disabled' => 'Biometrik dimatikan',
        'vault.unlocked' => 'Vault dibuka',
        'vault.unlock_failed' => 'Buka Vault gagal',
        'vault.locked_out' => 'Vault dikunci sementara',
        'vault.file_added' => 'Berkas Vault ditambah',
        'vault.file_opened' => 'Berkas Vault dibuka',
        'vault.file_deleted' => 'Berkas Vault dihapus',
    ];
    // Privasi: IP disamarkan, email disamarkan, dan kolom Data hanya memuat ID.
    $maskIp = function ($ip) {
        if (!$ip) {
            return '-';
        }
        if (str_contains($ip, ':')) {
            return implode(':', array_slice(explode(':', $ip), 0, 2)) . ':****';
        }
        $p = explode('.', $ip);
        return count($p) === 4 ? $p[0] . '.' . $p[1] . '.*.*' : '-';
    };
    $maskEmail = function ($e) {
        if (!$e || !str_contains($e, '@')) {
            return '';
        }
        [$n, $d] = explode('@', $e, 2);
        return mb_substr($n, 0, 1) . '***@' . $d;
    };
    $idsOnly = function ($m) {
        if (!is_array($m)) {
            return '';
        }
        $o = [];
        foreach ($m as $k => $v) {
            if (is_scalar($v) && (str_ends_with((string) $k, '_id') || $k === 'id')) {
                $o[] = $k . ': ' . $v;
            }
        }
        return implode(', ', $o);
    };
@endphp
<table>
    <tr>
        <th>Waktu</th>
        <th>Kejadian</th>
        <th>Pengguna</th>
        <th>IP</th>
        <th>Data</th>
    </tr>
    @forelse ($logs as $l)
        @php $bad = str_contains($l->event, 'failed') || str_contains($l->event, 'blocked') || str_contains($l->event, 'locked_out'); @endphp
        <tr>
            <td>{{ $l->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i:s') }}</td>
            <td><span
                    class="tag {{ $bad ? 'red' : (str_starts_with($l->event, 'admin.') ? '' : 'green') }}">{{ $labels[$l->event] ?? $l->event }}</span><br><span
                    class="mono">{{ $l->event }}</span></td>
            <td>{{ $l->user?->name ?? '-' }}<br><span class="mono">{{ $maskEmail($l->user?->email) }}</span></td>
            <td class="mono">{{ $maskIp($l->ip_address) }}</td>
            <td class="mono">{{ $idsOnly($l->metadata) }}</td>
        </tr>
    @empty
        <tr>
            <td colspan="5">Belum ada catatan.</td>
        </tr>
    @endforelse
</table>
