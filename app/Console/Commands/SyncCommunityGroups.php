<?php

namespace App\Console\Commands;

use App\Models\Community;
use App\Services\CommunityGroups;
use Illuminate\Console\Command;

class SyncCommunityGroups extends Command
{
    protected $signature = 'groups:sync-communities';

    protected $description = 'Buat grup chat untuk tiap komunitas dan samakan anggotanya dengan anggota aktif komunitas.';

    public function handle(): int
    {
        foreach (Community::where('is_active', true)->get() as $community) {
            $r = CommunityGroups::syncCommunity($community);
            $this->line("{$community->name}: grup #{$r['group_id']}, +{$r['added']} anggota, -{$r['removed']} anggota");
        }
        $this->info('Selesai.');

        return self::SUCCESS;
    }
}
