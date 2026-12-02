<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * Mengenkripsi isi pesan lama yang masih teks biasa. Aman dijalankan berulang:
 * baris yang sudah terenkripsi dilewati.
 *
 *   php artisan chat:encrypt-existing --dry-run   (hanya menghitung)
 *   php artisan chat:encrypt-existing             (mengenkripsi)
 *
 * CADANGKAN DATABASE SEBELUM MENJALANKAN, dan jangan pernah mengganti APP_KEY sesudahnya.
 */
class ChatEncryptExisting extends Command
{
    protected $signature = 'chat:encrypt-existing {--dry-run : Hanya hitung, tidak mengubah data}';

    protected $description = 'Enkripsi isi pesan chat lama yang masih teks biasa';

    public function handle(): int
    {
        $dry = (bool) $this->option('dry-run');
        $plain = 0;
        $already = 0;

        // DB::table melewati cast dan SoftDeletes, jadi pesan yang sudah "dihapus" ikut diproses.
        DB::table('messages')->whereNotNull('body')->where('body', '!=', '')
            ->orderBy('id')->chunkById(500, function ($rows) use ($dry, &$plain, &$already) {
                foreach ($rows as $row) {
                    try {
                        Crypt::decryptString($row->body);
                        $already++;
                        continue;
                    } catch (DecryptException) {
                        // teks biasa -> enkripsi
                    }

                    $plain++;
                    if (! $dry) {
                        DB::table('messages')->where('id', $row->id)->update(['body' => Crypt::encryptString($row->body)]);
                    }
                }
            });

        $this->info(($dry ? '[DRY RUN] ' : '')."Teks biasa: {$plain}, sudah terenkripsi: {$already}.");
        if ($dry && $plain > 0) {
            $this->line('Jalankan tanpa --dry-run untuk mengenkripsi.');
        }

        return self::SUCCESS;
    }
}
