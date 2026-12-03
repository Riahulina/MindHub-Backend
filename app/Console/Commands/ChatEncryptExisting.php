<?php

namespace App\Console\Commands;

use App\Models\MessageAttachment;
use App\Services\FileCrypt;
use Illuminate\Console\Command;

class ChatEncryptExisting extends Command
{
    protected $signature = 'chat:encrypt-files';

    protected $description = 'Enkripsi isi berkas lampiran chat lama yang masih tersimpan polos di disk server.';

    public function handle(): int
    {
        $done = 0;
        $skipped = 0;

        MessageAttachment::whereNull('file_deleted_at')->chunkById(100, function ($items) use (&$done, &$skipped) {
            foreach ($items as $att) {
                try {
                    FileCrypt::encryptExisting($att->file_path) ? $done++ : $skipped++;
                } catch (\Throwable $e) {
                    $this->warn("Gagal (id {$att->id}): ".$e->getMessage());
                }
            }
        });

        $this->info("{$done} berkas dienkripsi, {$skipped} dilewati (sudah terenkripsi atau berkas tidak ada).");

        return self::SUCCESS;
    }
}
