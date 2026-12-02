<?php

namespace Database\Seeders;

use App\Models\Community;
use App\Models\Field;
use App\Models\Profile;
use App\Models\User;
use App\Models\UserSecuritySetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $fields = [
            ['Web Development', 'HTML, CSS, JavaScript, database, backend, Laravel, React', 'globe'],
            ['Mobile Development', 'Dasar pemrograman mobile, Flutter, Kotlin, Android', 'smartphone'],
            ['Cyber Security', 'Dasar jaringan, keamanan sistem, kriptografi, etika keamanan', 'shield'],
            ['AI & Data', 'Python, pengolahan data, visualisasi, machine learning', 'brain'],
            ['UI/UX Design', 'Riset pengguna, user flow, wireframe, Figma, design system', 'palette'],
        ];

        foreach ($fields as [$name, $desc, $icon]) {
            $field = Field::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'description' => $desc, 'icon' => $icon, 'is_active' => true]
            );

            Community::firstOrCreate(
                ['field_id' => $field->id],
                ['name' => 'Komunitas ' . $name, 'description' => $desc, 'is_active' => true]
            );
        }

        // Admin awal. GANTI password lewat .env sebelum deploy.
        $admin = User::firstOrNew(['email' => env('ADMIN_EMAIL', 'admin@mindhub.test')]);
        if (! $admin->exists) {
            $admin->name = 'Admin MIND-HUB';
            $admin->password = env('ADMIN_PASSWORD', 'ChangeMe123!');
            $admin->role = User::ROLE_ADMIN;   // diset langsung, bukan dari request
            $admin->status = 'active';
            $admin->email_verified_at = now();
            $admin->save();

            Profile::create(['user_id' => $admin->id, 'username' => 'admin']);
            UserSecuritySetting::create(['user_id' => $admin->id]);
        }
    }
}
