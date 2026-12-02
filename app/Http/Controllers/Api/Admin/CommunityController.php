<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Community;
use App\Models\CommunityMember;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CommunityController extends Controller
{
    public function update(Request $request, Community $community)
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $community->update($data);

        return $community;
    }

    /** Ban / pulihkan anggota yang melanggar aturan. */
    public function updateMember(Request $request, Community $community, int $userId)
    {
        $data = $request->validate(['status' => ['required', Rule::in(['active', 'banned'])]]);

        $member = CommunityMember::where('community_id', $community->id)->where('user_id', $userId)->firstOrFail();
        $member->update(['status' => $data['status']]);

        return $member;
    }
}
