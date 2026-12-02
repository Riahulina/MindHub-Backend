<?php

namespace App\Console\Commands;

use App\Models\MessageAttachment;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PurgeChatAttachments extends Command
{
    protected $signature = 'chat:purge-attachments {--days=30}';

    protected $description = 'Hapus berkas chat di server yang belum diunduh penerima setelah sekian hari.';

    public function handle(): int
    {
        $count = 0;

        MessageAttachment::whereNull('file_deleted_at')
            ->where('created_at', '<', now()->subDays((int) $this->option('days')))
            ->chunkById(100, function ($items) use (&$count) {
                foreach ($items as $att) {
                    Storage::disk('local')->delete($att->file_path);
                    $att->update(['file_deleted_at' => now()]);
                    $count++;
                }
            });

        $this->info("{$count} berkas dihapus.");

        return self::SUCCESS;
    }
}
