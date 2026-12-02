<?php

namespace App\Services;

use App\Models\Community;
use App\Models\CommunityMember;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;

/**
 * Grup bawaan komunitas: satu grup chat per komunitas. Anggotanya mengikuti keanggotaan komunitas.
 * Pemilik grup = admin MIND-HUB pertama.
 */
class CommunityGroups
{
    public static function ensureGroup(Community $community): Conversation
    {
        $group = Conversation::where('community_id', $community->id)->first();
        if ($group) {
            return $group;
        }

        $owner = User::where('role', User::ROLE_ADMIN)->orderBy('id')->first();

        $group = Conversation::create([
            'conversation_type' => 'group',
            'title' => $community->name,
            'description' => $community->description,
            'created_by' => $owner?->id,
            'community_id' => $community->id,
        ]);

        if ($owner) {
            $group->participants()->create(['user_id' => $owner->id, 'role' => 'owner', 'joined_at' => now()]);
            Message::create([
                'conversation_id' => $group->id,
                'sender_id' => $owner->id,
                'message_type' => 'system',
                'body' => "Selamat datang di grup {$community->name}!",
                'sent_at' => now(),
            ]);
        }

        return $group;
    }

    /** Dipanggil saat keanggotaan komunitas berubah (join, leave, ban, pulih). */
    public static function syncMember(CommunityMember $m): void
    {
        $community = Community::find($m->community_id);
        if (! $community || ! $community->is_active) {
            return;
        }
        $group = self::ensureGroup($community);

        if ($m->status === 'active') {
            $group->participants()->firstOrCreate(
                ['user_id' => $m->user_id],
                ['role' => 'member', 'joined_at' => now()],
            );

            return;
        }

        // left / banned: keluarkan dari grup (pemilik grup tidak pernah dikeluarkan).
        $group->participants()->where('user_id', $m->user_id)->where('role', '!=', 'owner')->delete();
    }

    /** Samakan seluruh anggota grup dengan anggota aktif komunitas (untuk data lama / perbaikan). */
    public static function syncCommunity(Community $community): array
    {
        $group = self::ensureGroup($community);
        $active = CommunityMember::where('community_id', $community->id)->where('status', 'active')->pluck('user_id');

        $have = $group->participants()->pluck('user_id');
        $added = 0;
        foreach ($active->diff($have) as $uid) {
            $group->participants()->create(['user_id' => $uid, 'role' => 'member', 'joined_at' => now()]);
            $added++;
        }

        $removed = $group->participants()
            ->where('role', '!=', 'owner')
            ->whereNotIn('user_id', $active)
            ->delete();

        return ['group_id' => $group->id, 'added' => $added, 'removed' => $removed];
    }
}
