<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Community;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Services\CommunityGroups;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Grup chat (mirip WhatsApp). Peran: owner (pembuat), admin, member.
 * Anggota ditambahkan lewat undangan oleh owner/admin; admin MIND-HUB boleh memoderasi semua grup.
 */
class GroupController extends Controller
{
    private const WITH = ['users:users.id,users.name', 'users.profile:user_id,username,avatar_path'];

    private function max(): int
    {
        return (int) config('mindhub.group_max_members', 100);
    }

    /** Peran pemanggil di grup ini: owner|admin|member|null. Admin MIND-HUB dihitung sebagai 'admin'. */
    private function roleOf(Request $request, Conversation $c): ?string
    {
        $row = $c->participants()->where('user_id', $request->user()->id)->first();
        if ($row) {
            return $row->role;
        }

        return $request->user()->isAdmin() ? 'admin' : null;
    }

    private function group(Conversation $c): Conversation
    {
        abort_unless($c->isGroup(), 404);

        return $c;
    }

    private function manager(Request $request, Conversation $c): string
    {
        $role = $this->roleOf($request, $this->group($c));
        abort_unless(in_array($role, ['owner', 'admin'], true), 403, 'Hanya admin grup yang dapat melakukan ini.');

        return $role;
    }

    private function systemMessage(Conversation $c, int $userId, string $text): void
    {
        Message::create([
            'conversation_id' => $c->id,
            'sender_id' => $userId,
            'message_type' => 'system',
            'body' => $text,
            'sent_at' => now(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:300'],
            'member_ids' => ['nullable', 'array', 'max:' . ($this->max() - 1)],
            'member_ids.*' => ['integer', 'distinct', 'exists:users,id'],
        ]);
        $me = $request->user();

        $ids = User::whereIn('id', $data['member_ids'] ?? [])->where('status', 'active')->where('id', '!=', $me->id)->pluck('id');

        $c = DB::transaction(function () use ($data, $me, $ids) {
            $c = Conversation::create([
                'conversation_type' => 'group',
                'title' => trim($data['title']),
                'description' => $data['description'] ?? null,
                'created_by' => $me->id,
            ]);
            $c->participants()->create(['user_id' => $me->id, 'role' => 'owner', 'joined_at' => now()]);
            foreach ($ids as $id) {
                $c->participants()->create(['user_id' => $id, 'role' => 'member', 'joined_at' => now()]);
            }
            $this->systemMessage($c, $me->id, "{$me->name} membuat grup \"{$c->title}\"");

            return $c;
        });

        return response()->json($c->load(self::WITH), 201);
    }

    /** Ubah nama / deskripsi grup. */
    public function update(Request $request, Conversation $conversation)
    {
        $this->manager($request, $conversation);
        abort_if($conversation->community_id && ! $request->user()->isAdmin(), 403, 'Nama grup komunitas mengikuti nama komunitas.');
        $data = $request->validate([
            'title' => ['sometimes', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:300'],
        ]);
        $conversation->update($data);

        return $conversation->load(self::WITH);
    }

    public function addMembers(Request $request, Conversation $conversation)
    {
        $this->manager($request, $conversation);
        abort_if($conversation->community_id, 422, 'Anggota grup komunitas mengikuti keanggotaan komunitas. Ajak temanmu bergabung ke komunitasnya.');
        $data = $request->validate([
            'user_ids' => ['required', 'array', 'min:1', 'max:50'],
            'user_ids.*' => ['integer', 'distinct', 'exists:users,id'],
        ]);

        $existing = $conversation->participants()->pluck('user_id');
        $new = User::whereIn('id', $data['user_ids'])->where('status', 'active')->whereNotIn('id', $existing)->get(['id', 'name']);

        abort_if($existing->count() + $new->count() > $this->max(), 422, 'Anggota grup maksimal ' . $this->max() . ' orang.');

        DB::transaction(function () use ($conversation, $new, $request) {
            foreach ($new as $u) {
                $conversation->participants()->create(['user_id' => $u->id, 'role' => 'member', 'joined_at' => now()]);
            }
            if ($new->isNotEmpty()) {
                $this->systemMessage($conversation, $request->user()->id, $request->user()->name . ' menambahkan ' . $new->pluck('name')->implode(', '));
            }
        });

        return $conversation->load(self::WITH);
    }

    public function removeMember(Request $request, Conversation $conversation, int $userId)
    {
        $myRole = $this->manager($request, $conversation);
        abort_if($conversation->community_id && ! $request->user()->isAdmin(), 403, 'Hanya admin MIND-HUB yang dapat mengeluarkan anggota grup komunitas.');
        $target = $conversation->participants()->where('user_id', $userId)->firstOrFail();

        abort_if($target->role === 'owner', 403, 'Pembuat grup tidak dapat dikeluarkan.');
        abort_if($target->role === 'admin' && $myRole !== 'owner' && ! $request->user()->isAdmin(), 403, 'Hanya pembuat grup yang dapat mengeluarkan admin.');
        abort_if($userId === $request->user()->id, 422, 'Gunakan "Keluar grup".');

        $name = User::find($userId)?->name ?? 'Anggota';
        $target->delete();
        $this->systemMessage($conversation, $request->user()->id, "{$request->user()->name} mengeluarkan {$name}");

        return $conversation->load(self::WITH);
    }

    /** Jadikan admin / kembalikan ke anggota biasa (hanya pembuat grup). */
    public function setRole(Request $request, Conversation $conversation, int $userId)
    {
        $this->group($conversation);
        abort_if($conversation->community_id, 422, 'Peran di grup komunitas diatur oleh admin MIND-HUB.');
        abort_unless($this->roleOf($request, $conversation) === 'owner', 403, 'Hanya pembuat grup yang dapat mengatur admin.');
        $data = $request->validate(['role' => ['required', Rule::in(['admin', 'member'])]]);

        $target = $conversation->participants()->where('user_id', $userId)->firstOrFail();
        abort_if($target->role === 'owner', 422, 'Peran pembuat grup tidak dapat diubah.');
        $target->update(['role' => $data['role']]);

        return $conversation->load(self::WITH);
    }

    public function leave(Request $request, Conversation $conversation)
    {
        $this->group($conversation);
        $me = $request->user();
        $row = $conversation->participants()->where('user_id', $me->id)->firstOrFail();
        abort_if($conversation->community_id && $row->role === 'owner', 422, 'Pemilik grup komunitas tidak dapat keluar.');

        DB::transaction(function () use ($conversation, $row, $me) {
            $wasOwner = $row->role === 'owner';
            $row->delete();

            $rest = $conversation->participants()->orderByRaw("role = 'admin' desc")->orderBy('joined_at')->get();
            if ($rest->isEmpty()) {
                $conversation->delete(); // grup kosong dihapus
                return;
            }
            if ($wasOwner) {
                $rest->first()->update(['role' => 'owner']); // pembuat keluar: admin / anggota terlama jadi pembuat
            }
            $this->systemMessage($conversation, $me->id, "{$me->name} keluar dari grup");
        });

        return response()->noContent();
    }

    /** Masuk (lagi) ke grup bawaan sebuah komunitas; hanya untuk anggota aktif komunitas atau admin. */
    public function joinCommunityGroup(Request $request, Community $community)
    {
        abort_unless($community->is_active, 404);
        $user = $request->user();
        abort_unless($user->isAdmin() || $user->isActiveMemberOf($community->id), 403, 'Bergabunglah ke komunitas ini terlebih dahulu.');

        $group = CommunityGroups::ensureGroup($community);
        $group->participants()->firstOrCreate(['user_id' => $user->id], ['role' => 'member', 'joined_at' => now()]);

        return ['conversation_id' => $group->id];
    }

    /** Admin MIND-HUB: daftar semua grup untuk moderasi. */
    public function adminIndex(Request $request)
    {
        abort_unless($request->user()->isAdmin(), 403);
        $q = trim((string) $request->query('q', ''));

        return Conversation::where('conversation_type', 'group')
            ->when($q !== '', fn ($w) => $w->where('title', 'like', "%{$q}%"))
            ->withCount('participants as members_count')
            ->with(['latestMessage:id,conversation_id,sender_id,body,message_type,sent_at', 'creator:id,name'])
            ->orderByDesc(Message::select('sent_at')->whereColumn('conversation_id', 'conversations.id')->latest('sent_at')->limit(1))
            ->paginate(30);
    }

    /** Bisukan / aktifkan notifikasi push grup ini (juga berlaku untuk chat pribadi). */
    public function mute(Request $request, Conversation $conversation)
    {
        $data = $request->validate(['muted' => ['required', 'boolean']]);
        $updated = $conversation->participants()->where('user_id', $request->user()->id)->update(['is_muted' => $data['muted']]);
        abort_unless($updated || $conversation->participants()->where('user_id', $request->user()->id)->exists(), 404);

        return ['muted' => (bool) $data['muted']];
    }
}
