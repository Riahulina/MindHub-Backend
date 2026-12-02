<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Post;
use Illuminate\Http\Request;

/** Komentar/balasan HANYA untuk posting Community, bukan konten Home. */
class CommentController extends Controller
{
    public function index(Post $post)
    {
        abort_unless($post->status === 'published', 404);

        return $post->comments()
            ->whereNull('parent_comment_id')
            ->where('status', 'published')
            ->with([
                'user:id,name', 'user.profile:user_id,username,avatar_path',
                'replies' => fn ($q) => $q->where('status', 'published')->with('user:id,name', 'user.profile:user_id,username,avatar_path')->oldest(),
            ])
            ->oldest()
            ->paginate(20);
    }

    public function store(Request $request, Post $post)
    {
        abort_unless($post->status === 'published', 404);
        $user = $request->user();
        abort_unless($user->isAdmin() || $user->isActiveMemberOf($post->community_id), 403, 'Bergabunglah ke komunitas ini untuk berkomentar.');
        // Admin boleh mematikan komentar per komunitas (mis. agar materi tidak tertimpa).
        abort_unless($user->isAdmin() || $post->community?->comments_enabled, 403, 'Komentar di komunitas ini dinonaktifkan oleh admin.');

        $data = $request->validate([
            'content' => ['required', 'string', 'max:3000'],
            'parent_comment_id' => ['nullable', 'integer', 'exists:comments,id'],
        ]);

        // Balasan harus menempel pada komentar di posting yang SAMA
        if (! empty($data['parent_comment_id'])) {
            $parent = Comment::findOrFail($data['parent_comment_id']);
            abort_unless($parent->post_id === $post->id, 422, 'Komentar induk tidak berada di posting ini.');
        }

        $comment = $post->comments()->create([
            'user_id' => $request->user()->id,
            'parent_comment_id' => $data['parent_comment_id'] ?? null,
            'content' => $data['content'],
            'status' => 'published',
        ]);

        return response()->json($comment->load('user:id,name'), 201);
    }

    public function update(Request $request, Comment $comment)
    {
        abort_unless($comment->user_id === $request->user()->id, 403, 'Kamu bukan pemilik komentar ini.');

        $data = $request->validate(['content' => ['required', 'string', 'max:3000']]);
        $comment->update($data);

        return $comment;
    }

    public function destroy(Request $request, Comment $comment)
    {
        $u = $request->user();
        abort_unless($u->isAdmin() || $comment->user_id === $u->id, 403);
        $comment->delete();

        return response()->noContent();
    }
}
