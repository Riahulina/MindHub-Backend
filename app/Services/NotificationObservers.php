<?php

namespace App\Services;

use App\Models\Comment;
use App\Models\Material;
use App\Models\PostLike;
use App\Models\Roadmap;
use App\Models\UserNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Membuat notifikasi otomatis dari kejadian model, tanpa mengubah controller yang sudah ada.
 * Dipanggil sekali dari AppServiceProvider::boot().
 */
class NotificationObservers
{
    public static function register(): void
    {
        // Komentar baru -> pemilik posting (dan pemilik komentar bila ini balasan)
        Comment::created(function (Comment $c) {
            $post = $c->post;
            if (! $post) {
                return;
            }
            $actor = $c->user?->name ?? 'Seseorang';
            $snippet = Str::limit($c->content, 80);
            $data = ['post_id' => $post->id, 'community_id' => $post->community_id, 'comment_id' => $c->id, 'actor_id' => $c->user_id];
            $notified = [];

            if ($c->parent_comment_id && ($parent = $c->parent) && $parent->user_id !== $c->user_id) {
                Notifier::send($parent->user_id, 'comment_reply', "{$actor} membalas komentarmu", $snippet, $data);
                $notified[] = $parent->user_id;
            }
            if ($post->user_id !== $c->user_id && ! in_array($post->user_id, $notified, true)) {
                Notifier::send($post->user_id, 'post_comment', "{$actor} mengomentari postinganmu", $snippet, $data);
            }
        });

        // Like baru -> pemilik posting (sekali per orang per posting, tidak menumpuk saat like/unlike berulang)
        PostLike::created(function (PostLike $l) {
            $post = $l->post;
            if (! $post || $post->user_id === $l->user_id) {
                return;
            }
            $exists = UserNotification::where('user_id', $post->user_id)->where('type', 'post_like')
                ->where('data->post_id', $post->id)->where('data->actor_id', $l->user_id)->exists();
            if ($exists) {
                return;
            }
            $actor = $l->user?->name ?? 'Seseorang';
            Notifier::send($post->user_id, 'post_like', "{$actor} menyukai postinganmu", Str::limit($post->content, 80), [
                'post_id' => $post->id, 'community_id' => $post->community_id, 'actor_id' => $l->user_id,
            ]);
        });

        // Materi disetujui -> pembuat materi + pengguna yang memilih bidang itu
        $materialApproved = function (Material $m) {
            if ($m->moderation_status !== 'approved') {
                return;
            }
            $data = ['material_id' => $m->id, 'field_id' => $m->field_id];
            if ($m->created_by) {
                Notifier::send($m->created_by, 'material_approved', 'Materimu disetujui', $m->title, $data);
            }
            $fieldUsers = self::fieldUsers($m->field_id, except: $m->created_by);
            Notifier::send($fieldUsers, 'material_new', 'Materi baru di bidangmu', $m->title, $data);
        };
        Material::created($materialApproved);
        Material::updated(function (Material $m) use ($materialApproved) {
            if ($m->wasChanged('moderation_status')) {
                $materialApproved($m);
            }
        });

        // Roadmap dipublikasikan -> pengguna yang memilih bidang itu
        $roadmapPublished = function (Roadmap $r) {
            if (! $r->is_published) {
                return;
            }
            Notifier::send(self::fieldUsers($r->field_id, except: $r->created_by), 'roadmap_new', 'Roadmap baru di bidangmu', $r->title, [
                'roadmap_id' => $r->id, 'field_id' => $r->field_id,
            ]);
        };
        Roadmap::created($roadmapPublished);
        Roadmap::updated(function (Roadmap $r) use ($roadmapPublished) {
            if ($r->wasChanged('is_published')) {
                $roadmapPublished($r);
            }
        });
    }

    /** @return array<int> */
    private static function fieldUsers(?int $fieldId, ?int $except = null): array
    {
        if (! $fieldId) {
            return [];
        }

        return DB::table('user_fields')->where('field_id', $fieldId)
            ->when($except, fn ($q) => $q->where('user_id', '!=', $except))
            ->pluck('user_id')->all();
    }
}
