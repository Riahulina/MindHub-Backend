<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Mengenkripsi data lama yang masih teks biasa pada kolom-kolom sensitif.
 * Aman dijalankan berulang (baris yang sudah terenkripsi dilewati).
 *
 *   php artisan data:encrypt-existing --dry-run
 *   php artisan data:encrypt-existing
 *   php artisan data:encrypt-existing --table=ai_messages
 *
 * URUTAN WAJIB: migrate -> pasang cast pada model -> baru jalankan perintah ini.
 * CADANGKAN DATABASE DULU. Jangan pernah mengganti APP_KEY sesudahnya.
 */
class DataEncryptExisting extends Command
{
    protected $signature = 'data:encrypt-existing {--dry-run : Hanya hitung} {--table= : Batasi ke satu tabel}';

    protected $description = 'Enkripsi data lama pada kolom sensitif (chat, AI, nama berkas, laporan, portofolio)';

    /** Harus sama persis dengan kolom yang diberi cast SafeEncrypted di model. */
    private const TARGETS = [
        'messages' => ['body'],
        'ai_messages' => ['content'],
        'ai_conversations' => ['title'],
        'message_attachments' => ['original_name'],
        'vault_files' => ['original_name'],
        'reports' => ['description'],
        'certificates' => ['credential_url'],
        'portfolio_projects' => ['description', 'project_url', 'repository_url'],
    ];

    public function handle(): int
    {
        $dry = (bool) $this->option('dry-run');
        $only = $this->option('table');
        $summary = [];

        foreach (self::TARGETS as $table => $columns) {
            if ($only && $only !== $table) {
                continue;
            }
            if (! Schema::hasTable($table)) {
                $this->warn("Tabel {$table} tidak ada, dilewati.");

                continue;
            }

            foreach ($columns as $col) {
                if (! Schema::hasColumn($table, $col)) {
                    $this->warn("Kolom {$table}.{$col} tidak ada, dilewati.");

                    continue;
                }

                $plain = 0;
                $done = 0;

                DB::table($table)->whereNotNull($col)->where($col, '!=', '')
                    ->orderBy('id')->chunkById(500, function ($rows) use ($table, $col, $dry, &$plain, &$done) {
                        foreach ($rows as $row) {
                            try {
                                Crypt::decryptString($row->{$col});
                                $done++;

                                continue;
                            } catch (DecryptException) {
                                // teks biasa -> enkripsi
                            }

                            $plain++;
                            if (! $dry) {
                                DB::table($table)->where('id', $row->id)->update([$col => Crypt::encryptString($row->{$col})]);
                            }
                        }
                    }, 'id');

                $summary[] = ["{$table}.{$col}", $plain, $done];
            }
        }

        $this->table(['Kolom', $dry ? 'Teks biasa (akan dienkripsi)' : 'Dienkripsi sekarang', 'Sudah terenkripsi'], $summary);
        $this->info($dry ? 'DRY RUN: tidak ada data yang diubah.' : 'Selesai.');

        return self::SUCCESS;
    }
}
