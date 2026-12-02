<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Community;
use App\Models\CommunityMember;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CommunityController extends Controller
{
    /** Eksplorasi komunitas (boleh dilihat sebelum bergabung). */
    public function index(Request $request)
    {
        $uid = $request->user()->id;

        return Community::where('is_active', true)
            ->with('field:id,name,slug,icon')
            ->withCount(['memberships as members_count' => fn($q) => $q->where('status', 'active')])
            ->withExists(['memberships as is_member' => fn($q) => $q->where('user_id', $uid)->where('status', 'active')])
            ->orderBy('name')
            ->get();
    }

    public function show(Request $request, Community $community)
    {
        abort_unless($community->is_active, 404);
        $uid = $request->user()->id;

        return $community->load('field:id,name,slug,icon')
            ->loadCount(['memberships as members_count' => fn($q) => $q->where('status', 'active')])
            ->loadExists(['memberships as is_member' => fn($q) => $q->where('user_id', $uid)->where('status', 'active')]);
    }

    /** Join Community = manual. Tidak pernah dipanggil otomatis saat memilih bidang. */
    public function join(Request $request, Community $community)
    {
        abort_unless($community->is_active, 404);
        $user = $request->user();

        $member = CommunityMember::where('community_id', $community->id)->where('user_id', $user->id)->first();

        if ($member?->status === 'banned') {
            abort(403, 'Kamu tidak dapat bergabung ke komunitas ini.');
        }

        if ($member) {
            $member->update(['status' => 'active', 'joined_at' => now(), 'left_at' => null]);
        } else {
            $member = CommunityMember::create([
                'community_id' => $community->id,
                'user_id' => $user->id,
                'status' => 'active',
                'joined_at' => now(),
            ]);
        }

        return response()->json($member, 201);
    }

    public function leave(Request $request, Community $community)
    {
        $member = CommunityMember::where('community_id', $community->id)
            ->where('user_id', $request->user()->id)
            ->where('status', 'active')
            ->firstOrFail();

        $member->update(['status' => 'left', 'left_at' => now()]);

        return response()->json(['message' => 'Kamu keluar dari komunitas.']);
    }

    /** Pengaturan komunitas: hanya admin MIND-HUB. */
    public function settings(Request $request, Community $community)
    {
        abort_unless($request->user()->isAdmin(), 403, 'Hanya admin MIND-HUB yang dapat mengubah pengaturan komunitas.');

        $data = $request->validate([
            'mode' => ['sometimes', Rule::in(['open', 'announcement'])],
            'comments_enabled' => ['sometimes', 'boolean'],
        ]);
        $community->update($data);

        return $community->only(['id', 'mode', 'comments_enabled']);
    }

    public function members(Community $community)
    {
        abort_unless($community->is_active, 404);

        return CommunityMember::where('community_id', $community->id)
            ->where('status', 'active')
            ->with(['user:id,name', 'user.profile:user_id,username,avatar_path,profile_visibility'])
            ->orderBy('joined_at')
            ->paginate(30);
    }
}
