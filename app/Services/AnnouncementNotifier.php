<?php

namespace App\Services;

use App\Models\CommunityMember;
use App\Models\Post;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Pengumuman di komunitas bermode "announcement" -> notifikasi dalam aplikasi + push
 * ke semua anggota aktif komunitas (kecuali pengirimnya).
 * Dipanggil sekali dari NotificationObservers::register().
 */
class AnnouncementNotifier
{
    public static function register(): void
    {
        Post::created(function (Post $p) {
            DB::afterCommit(function () use ($p) {
                $c = $p->community;
                if (! $c || $c->mode !== 'announcement' || $p->status !== 'published') {
                    return;
                }

                $ids = CommunityMember::where('community_id', $c->id)
                    ->where('status', 'active')
                    ->where('user_id', '!=', $p->user_id)
                    ->pluck('user_id')->all();

                Notifier::send($ids, 'community_announcement', "Pengumuman di {$c->name}", Str::limit((string) $p->content, 100), [
                    'post_id' => $p->id,
                    'community_id' => $c->id,
                    'actor_id' => $p->user_id,
                ]);
            });
        });
    }
}
