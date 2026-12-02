<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Community;
use App\Models\CommunityMember;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\Post;
use App\Services\CommunityGroups;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Panel admin web: komunitas, postingan (sematan), anggota, dan grup chat. */
class AdminCommunityWebController extends Controller
{
    public function index()
    {
        $communities = Community::with('field:id,name')
            ->withCount(['memberships as members_count' => fn ($q) => $q->where('status', 'active'), 'posts'])
            ->orderBy('id')->get();
        $groups = Conversation::whereNotNull('community_id')->withCount('participants')->get()->keyBy('community_id');

        return view('admin.communities', compact('communities', 'groups'));
    }

    public function show(Community $community)
    {
        $posts = Post::with('user:id,name')->where('community_id', $community->id)
            ->orderByDesc('is_pinned')->orderByDesc('id')->limit(30)->get();
        $members = CommunityMember::with('user:id,name,email')
            ->where('community_id', $community->id)->where('status', 'active')->orderBy('id')->limit(100)->get();
        $group = Conversation::where('community_id', $community->id)->withCount('participants')->first();

        return view('admin.community_show', compact('community', 'posts', 'members', 'group'));
    }

    public function settings(Request $request, Community $community)
    {
        $data = $request->validate(['mode' => ['required', Rule::in(['open', 'announcement'])]]);
        $community->forceFill([
            'mode' => $data['mode'],
            'comments_enabled' => $request->boolean('comments_enabled'),
            'is_active' => $request->boolean('is_active'),
        ])->save();
        AuditLog::record('admin.community_updated', $request->user()->id, $request, [
            'community_id' => $community->id, 'mode' => $community->mode,
            'comments_enabled' => $community->comments_enabled, 'is_active' => $community->is_active, 'source' => 'web',
        ]);

        return back()->with('ok', 'Pengaturan komunitas disimpan.');
    }

    public function pin(Request $request, Post $post)
    {
        $pin = $request->boolean('pin');
        if ($pin) {
            abort_unless($post->status === 'published', 422, 'Hanya postingan yang tampil yang bisa disematkan.');
            $count = Post::where('community_id', $post->community_id)->where('is_pinned', true)->count();
            abort_if($count >= 3, 422, 'Maksimal 3 postingan yang disematkan.');
        }
        Post::whereKey($post->id)->update(['is_pinned' => $pin, 'pinned_at' => $pin ? now() : null]);
        AuditLog::record($pin ? 'admin.post_pinned' : 'admin.post_unpinned', $request->user()->id, $request, ['post_id' => $post->id, 'source' => 'web']);

        return back()->with('ok', $pin ? 'Postingan disematkan.' : 'Sematan dilepas.');
    }

    public function postStatus(Request $request, Post $post)
    {
        $data = $request->validate(['status' => ['required', Rule::in(['published', 'hidden'])]]);
        $update = ['status' => $data['status']];
        if ($data['status'] === 'hidden') {
            $update += ['is_pinned' => false, 'pinned_at' => null];
        }
        Post::whereKey($post->id)->update($update);
        AuditLog::record('admin.post_status', $request->user()->id, $request, ['post_id' => $post->id, 'status' => $data['status'], 'source' => 'web']);

        return back()->with('ok', $data['status'] === 'hidden' ? 'Postingan disembunyikan.' : 'Postingan ditampilkan lagi.');
    }

    /** Keluarkan anggota dari komunitas; grup bawaannya ikut disamakan. */
    public function memberRemove(Request $request, Community $community, int $userId)
    {
        CommunityMember::where('community_id', $community->id)->where('user_id', $userId)->where('status', 'active')
            ->update(['status' => 'left', 'left_at' => now()]);
        CommunityGroups::syncCommunity($community);
        AuditLog::record('admin.member_removed', $request->user()->id, $request, ['community_id' => $community->id, 'target_user_id' => $userId, 'source' => 'web']);

        return back()->with('ok', 'Anggota dikeluarkan dari komunitas dan grupnya.');
    }

    // ------------------------------------------------------------ grup buatan pengguna

    public function groups()
    {
        $groups = Conversation::where('conversation_type', 'group')->whereNull('community_id')
            ->with(['creator:id,name', 'participants.user:id,name,email'])
            ->withCount('participants')->latest('id')->paginate(15);

        return view('admin.groups', compact('groups'));
    }

    public function groupMemberRemove(Request $request, Conversation $conversation, int $userId)
    {
        abort_unless($conversation->conversation_type === 'group' && $conversation->community_id === null, 404);
        $p = ConversationParticipant::where('conversation_id', $conversation->id)->where('user_id', $userId)->firstOrFail();
        abort_if($p->role === 'owner', 422, 'Pemilik grup tidak bisa dikeluarkan dari sini.');
        $p->delete();
        AuditLog::record('admin.group_member_removed', $request->user()->id, $request, ['conversation_id' => $conversation->id, 'target_user_id' => $userId, 'source' => 'web']);

        return back()->with('ok', 'Anggota dikeluarkan dari grup.');
    }
}
