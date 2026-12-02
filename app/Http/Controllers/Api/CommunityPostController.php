<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Community;
use App\Models\CommunityMember;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** Posting diskusi di Community (BERBEDA dari konten Home). */
class CommunityPostController extends Controller
{
    public function index(Request $request, Community $community)
    {
        abort_unless($community->is_active, 404);
        $uid = $request->user()->id;

        return Post::where('community_id', $community->id)
            ->where('status', 'published')
            ->with(['user:id,name', 'user.profile:user_id,username,avatar_path', 'attachments'])
            ->withCount(['likes', 'comments'])
            ->withExists(['likes as liked_by_me' => fn($q) => $q->where('user_id', $uid)])
            ->orderByDesc('is_pinned')
            ->latest()
            ->paginate(15);
    }

    /**
     * Feed lintas komunitas.
     *  scope=for_you : posting dari komunitas yang diikuti + komunitas dari bidang yang dipilih
     *  scope=mine    : hanya dari komunitas yang diikuti (status active)
     */
    public function feed(Request $request)
    {
        $data = $request->validate(['scope' => ['nullable', Rule::in(['for_you', 'mine'])]]);
        $user = $request->user();

        $joined = CommunityMember::where('user_id', $user->id)->where('status', 'active')->pluck('community_id');

        $q = Post::where('status', 'published')
            ->whereHas('community', fn($c) => $c->where('is_active', true));

        if (($data['scope'] ?? 'for_you') === 'mine') {
            $q->whereIn('community_id', $joined);
        } else {
            $fieldIds = $user->fields()->pluck('fields.id');
            $q->where(fn($w) => $w
                ->whereIn('community_id', $joined)
                ->orWhereIn('community_id', Community::whereIn('field_id', $fieldIds)->select('id')));
        }

        return $q->with([
            'user:id,name',
            'user.profile:user_id,username,avatar_path',
            'community:id,name,field_id',
            'community.field:id,name,icon',
            'attachments',
        ])
            ->withCount(['likes', 'comments'])
            ->withExists(['likes as liked_by_me' => fn($x) => $x->where('user_id', $user->id)])
            ->latest()
            ->paginate(15);
    }

    public function show(Request $request, Post $post)
    {
        abort_unless($post->status === 'published' || $request->user()->isAdmin() || $post->user_id === $request->user()->id, 404);

        $user = $request->user();

        $post->load([
            'user:id,name',
            'user.profile:user_id,username,avatar_path',
            'attachments',
            'community:id,name,field_id',
            'community.field:id,name,icon',
        ])
            ->loadCount(['likes', 'comments'])
            ->loadExists(['likes as liked_by_me' => fn($q) => $q->where('user_id', $user->id)]);

        // Dipakai aplikasi untuk menampilkan kolom komentar atau ajakan Join.
        $post->setAttribute('is_member', $user->isAdmin() || $user->isActiveMemberOf($post->community_id));
        $post->setAttribute('comments_enabled', (bool) $post->community?->comments_enabled);

        return $post;
    }

    public function store(Request $request, Community $community)
    {
        abort_unless($community->is_active, 404);
        $user = $request->user();

        // Komunitas mode Pengumuman: hanya admin MIND-HUB yang boleh memposting.
        if ($community->mode === 'announcement') {
            abort_unless($user->isAdmin(), 403, 'Komunitas ini khusus pengumuman dari admin.');
        } else {
            // Hanya anggota aktif (atau admin) yang boleh memposting.
            abort_unless($user->isAdmin() || $user->isActiveMemberOf($community->id), 403, 'Bergabunglah ke komunitas ini terlebih dahulu.');
        }

        $data = $request->validate([
            'post_type' => ['required', Rule::in(['discussion', 'question', 'experience', 'project'])],
            'content' => ['required', 'string', 'max:10000'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'mimes:' . implode(',', config('mindhub.learning_attachment_mimes')), 'max:' . config('mindhub.max_attachment_kb')],
        ]);

        $post = DB::transaction(function () use ($request, $data, $community, $user) {
            $post = Post::create([
                'community_id' => $community->id,
                'user_id' => $user->id,
                'post_type' => $data['post_type'],
                'content' => $data['content'],
                'status' => 'published',
            ]);

            foreach ($request->file('attachments', []) as $file) {
                $post->attachments()->create([
                    'file_path' => $file->store('community-posts', 'public'),
                    'file_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType(),
                    'file_size' => $file->getSize(),
                ]);
            }

            return $post;
        });

        return response()->json($post->load('attachments'), 201);
    }

    public function update(Request $request, Post $post)
    {
        abort_unless($post->user_id === $request->user()->id, 403, 'Kamu bukan pemilik posting ini.');

        $data = $request->validate(['content' => ['required', 'string', 'max:10000']]);
        $post->update($data);

        return $post;
    }

    /** Pemilik menghapus miliknya; Admin menjalankan moderasi. */
    public function destroy(Request $request, Post $post)
    {
        $u = $request->user();
        abort_unless($u->isAdmin() || $post->user_id === $u->id, 403);

        foreach ($post->attachments as $att) {
            Storage::disk('public')->delete($att->file_path);
        }
        $post->delete();

        return response()->noContent();
    }

    /** Sematkan posting di bagian atas komunitas (admin, maksimal 3 per komunitas). */
    public function pin(Request $request, Post $post)
    {
        abort_unless($request->user()->isAdmin(), 403, 'Hanya admin MIND-HUB yang dapat menyematkan posting.');
        abort_unless($post->status === 'published', 404);

        if (! $post->is_pinned) {
            $count = Post::where('community_id', $post->community_id)->where('is_pinned', true)->count();
            abort_if($count >= 3, 422, 'Maksimal 3 posting disematkan per komunitas. Lepas salah satu dulu.');
            $post->update(['is_pinned' => true, 'pinned_at' => now()]);
        }

        return ['is_pinned' => true];
    }

    public function unpin(Request $request, Post $post)
    {
        abort_unless($request->user()->isAdmin(), 403, 'Hanya admin MIND-HUB yang dapat melepas sematan.');
        $post->update(['is_pinned' => false, 'pinned_at' => null]);

        return ['is_pinned' => false];
    }

    public function toggleLike(Request $request, Post $post)
    {
        abort_unless($post->status === 'published', 404);
        abort_unless($request->user()->isAdmin() || $request->user()->isActiveMemberOf($post->community_id), 403, 'Hanya anggota komunitas yang dapat memberi Like.');

        $like = $post->likes()->where('user_id', $request->user()->id)->first();

        if ($like) {
            $like->delete();
            $liked = false;
        } else {
            $post->likes()->create(['user_id' => $request->user()->id]);
            $liked = true;
        }

        return ['liked' => $liked, 'likes_count' => $post->likes()->count()];
    }
}
