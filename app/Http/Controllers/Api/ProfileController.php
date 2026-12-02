<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\LearningPost;
use App\Models\Post;
use App\Models\Profile;
use App\Models\UserMaterialProgress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    /** Profil milik sendiri (lengkap) + angka ringkas untuk layar Profile. */
    public function me(Request $request)
    {
        $user = $request->user()->load(['profile', 'fields:id,name,slug,icon', 'portfolioProjects', 'certificates']);

        return array_merge($user->toArray(), ['stats' => $this->stats($user)]);
    }

    /** Update profil milik sendiri saja. user_id selalu diambil dari token, bukan dari request. */
    public function update(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'username' => ['sometimes', 'alpha_dash', 'min:3', 'max:50', Rule::unique('profiles', 'username')->ignore($user->id, 'user_id')],
            'bio' => ['nullable', 'string', 'max:500'],
            'university' => ['nullable', 'string', 'max:255'],
            'major' => ['nullable', 'string', 'max:255'],
            'semester' => ['nullable', 'integer', 'between:1,8'],
            'profile_visibility' => ['sometimes', Rule::in(['public', 'members', 'private'])],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ]);

        if (isset($data['name'])) {
            $user->update(['name' => $data['name']]);
        }

        $profileData = collect($data)->except(['name', 'avatar'])->all();

        if ($request->hasFile('avatar')) {
            $old = $user->profile?->avatar_path;
            $profileData['avatar_path'] = $request->file('avatar')->store('avatars', 'public');
            if ($old) {
                Storage::disk('public')->delete($old);
            }
        }

        $user->profile()->updateOrCreate(['user_id' => $user->id], $profileData);

        return $user->load('profile');
    }

    /**
     * Cari pengguna untuk memulai chat (nama atau username).
     * Hanya profil berstatus "public" dan akun aktif; diri sendiri tidak ikut. Email tidak pernah dikirim.
     */
    public function search(Request $request)
    {
        $data = $request->validate(['q' => ['required', 'string', 'min:2', 'max:50']]);
        $term = '%' . addcslashes($data['q'], '%_\\') . '%';

        return Profile::with('user:id,name')
            ->where('profile_visibility', 'public')
            ->where('user_id', '!=', $request->user()->id)
            ->whereHas('user', fn($u) => $u->where('status', 'active'))
            ->where(function ($w) use ($term) {
                $w->where('username', 'like', $term)
                    ->orWhereHas('user', fn($u) => $u->where('name', 'like', $term));
            })
            ->orderBy('username')
            ->limit(20)
            ->get()
            ->map(fn($p) => [
                'id' => $p->user_id,
                'name' => $p->user->name,
                'username' => $p->username,
                'avatar_path' => $p->avatar_path,
            ])
            ->values();
    }

    /** Profil publik orang lain: hanya data yang memang boleh dilihat. Email tidak ikut. */
    public function show(Request $request, string $username)
    {
        $profile = Profile::with('user:id,name')->where('username', $username)->firstOrFail();
        $viewer = $request->user();
        $isOwner = $viewer->id === $profile->user_id;

        if (! $isOwner && ! $viewer->isAdmin()) {
            if ($profile->profile_visibility === 'private') {
                abort(403, 'Profil ini bersifat privat.');
            }
            if ($profile->profile_visibility === 'members') {
                // hanya yang punya minimal satu komunitas yang sama
                $shared = $viewer->communityMemberships()->where('status', 'active')
                    ->whereIn('community_id', function ($q) use ($profile) {
                        $q->select('community_id')->from('community_members')
                            ->where('user_id', $profile->user_id)->where('status', 'active');
                    })->exists();
                abort_unless($shared, 403, 'Profil ini hanya untuk sesama anggota komunitas.');
            }
        }

        return [
            'name' => $profile->user->name,
            'username' => $profile->username,
            'bio' => $profile->bio,
            'university' => $profile->university,
            'major' => $profile->major,
            'semester' => $profile->semester,
            'avatar_path' => $profile->avatar_path,
            'fields' => $profile->user->fields()->select('fields.id', 'fields.name', 'fields.slug')->get(),
            'portfolio_projects' => $profile->user->portfolioProjects()->latest()->get(),
            'certificates' => $profile->user->certificates()->latest('issued_at')->get(),
        ];
    }

    /**
     * Tiga angka di layar Profile.
     *  - materials_completed: materi RESMI yang selesai (sama dengan hitungan di Home).
     *  - projects: konten bertipe "project" yang kamu bagikan + proyek portfolio.
     *  - discussions: posting Community + komentar yang masih tayang.
     */
    private function stats($user): array
    {
        $materials = UserMaterialProgress::where('user_id', $user->id)
            ->where('status', 'completed')
            ->whereHas('material', fn($q) => $q->official()->approved())
            ->count();

        $projects = LearningPost::where('user_id', $user->id)
            ->where('post_type', 'project')
            ->where('status', 'published')
            ->count() + $user->portfolioProjects()->count();

        $discussions = Post::where('user_id', $user->id)->where('status', 'published')->count()
            + Comment::where('user_id', $user->id)->where('status', 'published')->count();

        return [
            'materials_completed' => $materials,
            'projects' => $projects,
            'discussions' => $discussions,
        ];
    }
}
