<?php

namespace Database\Seeders;

use App\Models\Field;
use App\Models\LearningPost;
use App\Models\Material;
use App\Models\Roadmap;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Data contoh Class & Roadmap + konten Home.
 * Aman dijalankan berulang (tidak menggandakan data) dan TIDAK menghapus user yang sudah ada:
 *   php artisan db:seed --class=RoadmapSeeder
 *
 * Tautan hanya mengarah ke dokumentasi resmi sebagai contoh; ganti dengan materi pilihanmu.
 */
class RoadmapSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', 'admin')->first();

        if (! $admin) {
            $this->command?->warn('Admin belum ada. Jalankan DatabaseSeeder dulu.');

            return;
        }

        $mdn = 'https://developer.mozilla.org/';
        $laravel = 'https://laravel.com/docs';

        $catalog = [
            'web-development' => [
                'title' => 'Web Development Dasar',
                'description' => 'Dari halaman statis sampai aplikasi web dengan backend Laravel.',
                'difficulty' => 'beginner',
                'steps' => [
                    ['HTML & CSS Dasar', 10, [
                        ['Struktur halaman dengan HTML', 'article', $mdn],
                        ['Styling dengan CSS dan Flexbox', 'article', $mdn],
                        ['Latihan: buat halaman profil', 'exercise', null],
                    ]],
                    ['JavaScript Dasar', 14, [
                        ['Dasar JavaScript: variabel dan fungsi', 'article', $mdn],
                        ['Manipulasi DOM', 'article', $mdn],
                        ['Latihan: To-Do List interaktif', 'exercise', null],
                    ]],
                    ['Database & SQL', 8, [
                        ['Konsep database relasional', 'article', null],
                        ['Query SQL dasar', 'article', null],
                    ]],
                    ['Backend dengan Laravel', 20, [
                        ['Routing dan Controller', 'link', $laravel],
                        ['Eloquent ORM dan Migration', 'link', $laravel],
                        ['Membuat REST API', 'article', null],
                    ]],
                    ['Final Project', 24, [
                        ['Proyek akhir: aplikasi web sederhana', 'project', null],
                    ]],
                ],
            ],
            'cyber-security' => [
                'title' => 'Dasar Cyber Security',
                'description' => 'Fondasi jaringan, keamanan aplikasi web, dan etika keamanan.',
                'difficulty' => 'beginner',
                'steps' => [
                    ['Dasar Jaringan', 8, [
                        ['Model OSI dan TCP/IP', 'article', null],
                        ['Latihan: membaca paket data', 'exercise', null],
                    ]],
                    ['Keamanan Aplikasi Web', 10, [
                        ['OWASP Top 10', 'link', 'https://owasp.org/'],
                        ['Autentikasi dan otorisasi', 'article', null],
                    ]],
                    ['Etika & Praktik Aman', 4, [
                        ['Etika keamanan dan batas hukum', 'article', null],
                    ]],
                ],
            ],
            'mobile-development' => [
                'title' => 'Mobile Development dengan Flutter',
                'description' => 'Membuat aplikasi mobile pertamamu, dari widget sampai terhubung ke API.',
                'difficulty' => 'beginner',
                'steps' => [
                    ['Dart & Widget Dasar', 10, [
                        ['Dasar bahasa Dart', 'link', 'https://dart.dev/'],
                        ['Widget dan layout', 'link', 'https://docs.flutter.dev/'],
                    ]],
                    ['State & Navigasi', 8, [
                        ['State management sederhana', 'article', null],
                        ['Navigasi antarhalaman', 'article', null],
                    ]],
                    ['Terhubung ke API', 12, [
                        ['Memanggil REST API', 'article', null],
                        ['Proyek: aplikasi katalog', 'project', null],
                    ]],
                ],
            ],
        ];

        foreach ($catalog as $slug => $rm) {
            $field = Field::where('slug', $slug)->first();
            if (! $field) {
                continue;
            }

            $roadmap = Roadmap::updateOrCreate(
                ['field_id' => $field->id, 'title' => $rm['title']],
                [
                    'description' => $rm['description'],
                    'difficulty_level' => $rm['difficulty'],
                    'is_published' => true,
                    'created_by' => $admin->id,
                ]
            );

            foreach ($rm['steps'] as $i => [$stepTitle, $hours, $materials]) {
                $step = $roadmap->steps()->updateOrCreate(
                    ['step_order' => $i + 1],
                    ['title' => $stepTitle, 'estimated_hours' => $hours]
                );

                foreach ($materials as [$title, $type, $url]) {
                    Material::updateOrCreate(
                        ['roadmap_step_id' => $step->id, 'title' => $title],
                        [
                            'field_id' => $field->id,
                            'created_by' => $admin->id,
                            'source_type' => 'official',
                            'content_type' => $type,
                            'external_url' => $url,
                            'moderation_status' => 'approved',
                            'published_at' => now(),
                        ]
                    );
                }
            }
        }

        // Konten contoh untuk Home (Like & Bookmark saja)
        $posts = [
            ['web-development', 'tutorial', 'Best Practices Web Development',
                "Beberapa kebiasaan yang membuat kode web lebih rapi:\n\n- Pakai nama class dan variabel yang jelas.\n- Pisahkan struktur (HTML), gaya (CSS), dan perilaku (JavaScript).\n- Validasi input di server, bukan hanya di browser.\n- Commit kecil dan sering dengan pesan yang bermakna."],
            ['mobile-development', 'project', 'Aplikasi To-Do List dengan Flutter',
                "Proyek pertama yang cocok untuk belajar state dan navigasi di Flutter. Fiturnya: tambah tugas, tandai selesai, dan hapus. Mulai dari satu layar, lalu tambahkan penyimpanan lokal."],
            ['cyber-security', 'reference', 'Checklist keamanan akun untuk mahasiswa',
                "Aktifkan verifikasi dua langkah, gunakan password manager, jangan memakai password yang sama di banyak layanan, dan perbarui perangkat secara berkala."],
        ];

        foreach ($posts as [$slug, $type, $title, $content]) {
            $field = Field::where('slug', $slug)->first();

            LearningPost::firstOrCreate(
                ['user_id' => $admin->id, 'title' => $title],
                [
                    'field_id' => $field?->id,
                    'post_type' => $type,
                    'content' => $content,
                    'status' => 'published',
                    'published_at' => now(),
                ]
            );
        }

        $this->command?->info('Roadmap, materi, dan konten Home contoh sudah terisi.');
    }
}
