<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LearningPost;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Konten Home (Learning Feed): materi, tutorial, referensi, proyek.
 * Interaksi HANYA Like dan Bookmark. TIDAK ADA komentar di sini.
 */
class LearningPostController extends Controller
{
    public function index(Request $request)
    {
        $f = $request->validate([
            'field_id' => ['nullable', 'integer', 'exists:fields,id'],
            'post_type' => ['nullable', Rule::in(['material', 'tutorial', 'reference', 'project'])],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $uid = $request->user()->id;

        return LearningPost::published()
            ->with(['user:id,name', 'user.profile:user_id,username,avatar_path', 'field:id,name,slug'])
            ->withCount(['likes', 'attachments'])
            ->withExists([
                'likes as liked_by_me' => fn($q) => $q->where('users.id', $uid),
                'bookmarks as bookmarked_by_me' => fn($q) => $q->where('users.id', $uid),
            ])
            ->when($f['field_id'] ?? null, fn($q, $v) => $q->where('field_id', $v))
            ->when($f['post_type'] ?? null, fn($q, $v) => $q->where('post_type', $v))
            ->when($f['q'] ?? null, fn($q, $v) => $q->where('title', 'like', '%' . $v . '%'))
            ->latest('published_at')
            ->paginate(15);
    }

    public function show(Request $request, LearningPost $learningPost)
    {
        $this->authorizeView($request, $learningPost);
        $uid = $request->user()->id;

        return $learningPost->load(['user:id,name', 'user.profile:user_id,username,avatar_path', 'field:id,name,slug', 'attachments'])
            ->loadCount('likes')
            ->loadExists([
                'likes as liked_by_me' => fn($q) => $q->where('users.id', $uid),
                'bookmarks as bookmarked_by_me' => fn($q) => $q->where('users.id', $uid),
            ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'field_id' => ['nullable', 'integer', 'exists:fields,id'],
            'post_type' => ['required', Rule::in(['material', 'tutorial', 'reference', 'project'])],
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:20000'],
            'status' => ['nullable', Rule::in(['draft', 'published'])],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'mimes:' . implode(',', config('mindhub.learning_attachment_mimes')), 'max:' . config('mindhub.max_attachment_kb')],
        ]);

        $status = $data['status'] ?? 'published';

        $post = DB::transaction(function () use ($request, $data, $status) {
            $post = LearningPost::create([
                'user_id' => $request->user()->id,
                'field_id' => $data['field_id'] ?? null,
                'post_type' => $data['post_type'],
                'title' => $data['title'],
                'content' => $data['content'],
                'status' => $status,
                'published_at' => $status === 'published' ? now() : null,
            ]);

            foreach ($request->file('attachments', []) as $file) {
                $post->attachments()->create([
                    'file_path' => $file->store('learning-posts', 'public'),
                    'file_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType(),
                    'file_size' => $file->getSize(),
                ]);
            }

            return $post;
        });

        return response()->json($post->load('attachments'), 201);
    }

    public function update(Request $request, LearningPost $learningPost)
    {
        // Pemilik saja. Admin moderasi lewat hide/destroy, bukan menulis ulang isi orang lain.
        abort_unless($learningPost->user_id === $request->user()->id, 403, 'Kamu bukan pemilik konten ini.');

        $data = $request->validate([
            'field_id' => ['nullable', 'integer', 'exists:fields,id'],
            'post_type' => ['sometimes', Rule::in(['material', 'tutorial', 'reference', 'project'])],
            'title' => ['sometimes', 'string', 'max:255'],
            'content' => ['sometimes', 'string', 'max:20000'],
            'status' => ['sometimes', Rule::in(['draft', 'published'])],
        ]);

        if (($data['status'] ?? null) === 'published' && ! $learningPost->published_at) {
            $data['published_at'] = now();
        }

        $learningPost->update($data);

        return $learningPost;
    }

    public function destroy(Request $request, LearningPost $learningPost)
    {
        $u = $request->user();
        abort_unless($u->isAdmin() || $learningPost->user_id === $u->id, 403);

        foreach ($learningPost->attachments as $att) {
            Storage::disk('public')->delete($att->file_path);
        }
        $learningPost->delete();

        return response()->noContent();
    }

    public function toggleLike(Request $request, LearningPost $learningPost)
    {
        $this->authorizeView($request, $learningPost);
        $result = $learningPost->likes()->toggle([$request->user()->id]);

        return [
            'liked' => count($result['attached']) > 0,
            'likes_count' => $learningPost->likes()->count(),
        ];
    }

    public function toggleBookmark(Request $request, LearningPost $learningPost)
    {
        $this->authorizeView($request, $learningPost);
        $result = $learningPost->bookmarks()->toggle([$request->user()->id]);

        return ['bookmarked' => count($result['attached']) > 0];
    }

    /** Daftar bookmark milik sendiri. */
    public function bookmarks(Request $request)
    {
        $uid = $request->user()->id;

        return $request->user()->bookmarkedLearningPosts()
            ->where('learning_posts.status', 'published')
            ->with(['user:id,name', 'user.profile:user_id,username,avatar_path', 'field:id,name,slug'])
            ->withCount('likes')
            ->withExists([
                'likes as liked_by_me' => fn($q) => $q->where('users.id', $uid),
            ])
            ->latest('post_bookmarks.created_at')
            ->paginate(15);
    }

    /** Konten milik sendiri (termasuk draft). */
    public function mine(Request $request)
    {
        return $request->user()->learningPosts()->latest()->paginate(15);
    }

    private function authorizeView(Request $request, LearningPost $post): void
    {
        $u = $request->user();
        if ($post->status !== 'published') {
            abort_unless($u->isAdmin() || $post->user_id === $u->id, 404);
        }
    }
}
