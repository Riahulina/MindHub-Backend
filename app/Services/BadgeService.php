<?php

namespace App\Services;

use App\Models\Material;
use App\Models\UserBadge;
use App\Models\UserMaterialProgress;

/**
 * Pemberian badge. Dipanggil dari ProgressController saat sebuah materi menjadi "completed".
 * Aman dipanggil berulang: badge yang sama tidak pernah dobel (unique user+code+ref).
 */
class BadgeService
{
    /** Jumlah materi selesai -> badge tonggak. */
    private const MILESTONES = [
        1 => 'Langkah Pertama',
        5 => 'Pelajar Tekun',
        10 => 'Penjelajah Ilmu',
        25 => 'Ahli Muda',
    ];

    public static function onMaterialCompleted(int $userId, int $materialId): void
    {
        try {
            $material = Material::find($materialId);
            if (! $material) {
                return;
            }

            self::award($userId, 'material', $materialId, 'Selesai: '.$material->title, 'Menyelesaikan materi "'.$material->title.'"');

            $done = UserMaterialProgress::where('user_id', $userId)->where('status', 'completed')->count();
            foreach (self::MILESTONES as $n => $name) {
                if ($done >= $n) {
                    self::award($userId, "milestone_{$n}", 0, $name, "Menyelesaikan {$n} materi");
                }
            }
        } catch (\Throwable $e) {
            // Badge tidak boleh menggagalkan penandaan materi selesai.
            \Log::warning('badge.award_failed', ['error' => $e->getMessage()]);
        }
    }

    private static function award(int $userId, string $code, int $refId, string $title, string $desc): void
    {
        $badge = UserBadge::firstOrCreate(
            ['user_id' => $userId, 'code' => $code, 'ref_id' => $refId],
            ['title' => $title, 'description' => $desc, 'awarded_at' => now()],
        );

        if ($badge->wasRecentlyCreated) {
            Notifier::send($userId, 'badge_earned', 'Badge baru: '.$title, $desc, ['badge_id' => $badge->id]);
        }
    }
}
