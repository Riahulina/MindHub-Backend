<?php

namespace Database\Seeders;

use App\Models\Comment;
use App\Models\Community;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Posting contoh untuk Community (hanya agar feed tidak kosong saat uji).
 * Aman dijalankan berulang dan tidak menghapus apa pun:
 *   php artisan db:seed --class=CommunitySeeder
 */
class CommunitySeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', 'admin')->first();

        if (! $admin) {
            $this->command?->warn('Admin belum ada. Jalankan DatabaseSeeder dulu.');

            return;
        }

        $samples = [
            ['web-development', 'question', 'Ada yang punya rekomendasi course Laravel online yang bagus?'],
            ['web-development', 'experience', 'Tips persiapan magang: mulai dari portofolio kecil yang benar-benar selesai.'],
            ['ai-data', 'discussion', 'Sharing dataset untuk project machine learning, siapa tahu ada yang butuh?'],
            ['mobile-development', 'project', 'Lagi membuat aplikasi to-do dengan Flutter. Ada saran state management yang simpel?'],
            ['cyber-security', 'discussion', 'Apa langkah pertama yang kalian sarankan untuk belajar keamanan web?'],
        ];

        $first = null;

        foreach ($samples as [$slug, $type, $content]) {
            $community = Community::whereHas('field', fn ($q) => $q->where('slug', $slug))->first();
            if (! $community) {
                continue;
            }

            $post = Post::firstOrCreate(
                ['community_id' => $community->id, 'user_id' => $admin->id, 'content' => $content],
                ['post_type' => $type, 'status' => 'published']
            );

            $first ??= $post;
        }

        if ($first) {
            Comment::firstOrCreate(
                ['post_id' => $first->id, 'user_id' => $admin->id, 'content' => 'Mulai dari dokumentasi resmi Laravel, lalu coba bangun proyek kecil.'],
                ['status' => 'published']
            );
        }

        $this->command?->info('Posting contoh Community sudah terisi.');
    }
}
