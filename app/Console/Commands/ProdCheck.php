<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

/**
 * Memeriksa kesiapan konfigurasi produksi: php artisan prod:check
 * Keluar dengan kode 1 bila ada yang GAGAL, jadi bisa dipakai di skrip deploy.
 */
class ProdCheck extends Command
{
    protected $signature = 'prod:check';

    protected $description = 'Periksa kesiapan konfigurasi keamanan untuk produksi';

    public function handle(): int
    {
        $rows = [];
        $add = function (string $name, bool $ok, string $hint) use (&$rows) {
            $rows[] = [$name, $ok ? 'LULUS' : 'GAGAL', $ok ? '' : $hint];
        };

        $add('APP_ENV = production', config('app.env') === 'production', 'Set APP_ENV=production');
        $add('APP_DEBUG = false', config('app.debug') === false, 'Set APP_DEBUG=false (error rinci membocorkan struktur aplikasi)');
        $add('APP_KEY terisi', filled(config('app.key')), 'Jalankan php artisan key:generate (dan cadangkan nilainya!)');
        $add('APP_URL memakai https', str_starts_with((string) config('app.url'), 'https://'), 'Set APP_URL=https://domainmu');
        $add('Cookie sesi hanya lewat HTTPS', config('session.secure') === true, 'Set SESSION_SECURE_COOKIE=true');
        $add('Cookie sesi HttpOnly', config('session.http_only') !== false, 'Set SESSION_HTTP_ONLY=true');
        $add('Reverb memakai WSS', config('reverb.apps.apps.0.options.scheme') === 'https', 'Set REVERB_SCHEME=https (WSS lewat reverse proxy)');
        $add('Konfigurasi di-cache', $this->laravel->configurationIsCached(), 'Jalankan php artisan config:cache');
        $logLevel = config('logging.channels.single.level', config('logging.channels.daily.level', 'debug'));
        $add('LOG_LEVEL tidak debug', $logLevel !== 'debug', 'Set LOG_LEVEL=warning atau error');

        $weak = ['password', 'password123', 'admin', 'admin123', '12345678', 'qwerty123', 'mindhub123'];
        $weakAdmins = User::where('role', 'admin')->get()->filter(function ($u) use ($weak) {
            foreach ($weak as $w) {
                if (Hash::check($w, $u->password)) {
                    return true;
                }
            }

            return false;
        });
        $add('Password admin bukan password umum', $weakAdmins->isEmpty(), 'Ganti password: ' . $weakAdmins->pluck('email')->implode(', '));

        $this->table(['Pemeriksaan', 'Hasil', 'Perbaikan'], $rows);

        $fail = collect($rows)->where(1, 'GAGAL')->count();
        $fail ? $this->error("$fail pemeriksaan GAGAL.") : $this->info('Semua pemeriksaan lulus.');

        return $fail ? self::FAILURE : self::SUCCESS;
    }
}
