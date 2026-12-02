<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ConversationController extends Controller
{
    /** Hanya percakapan yang user ikuti. */
    public function index(Request $request)
    {
        $uid = $request->user()->id;

        return Conversation::whereHas('participants', fn($q) => $q->where('user_id', $uid))
            ->with([
                'users:users.id,users.name',
                'users.profile:user_id,username,avatar_path',
                'latestMessage:id,conversation_id,sender_id,body,message_type,sent_at',
                'latestMessage.reads:id,message_id,user_id', // untuk centang terbaca pada pesan terakhirmu
            ])
            ->withCount(['messages as unread_count' => function ($q) use ($uid) {
                $q->where('sender_id', '!=', $uid)
                    ->whereDoesntHave('reads', fn($r) => $r->where('user_id', $uid));
            }])
            ->orderByDesc(
                \App\Models\Message::select('sent_at')->whereColumn('conversation_id', 'conversations.id')->latest('sent_at')->limit(1)
            )
            ->paginate(20);
    }

    /** Mulai chat langsung dengan user lain; pakai percakapan lama bila sudah ada. */
    public function storeDirect(Request $request)
    {
        $data = $request->validate(['user_id' => ['required', 'integer', 'exists:users,id']]);
        $me = $request->user();

        abort_if($data['user_id'] === $me->id, 422, 'Tidak bisa chat dengan diri sendiri.');

        $other = User::findOrFail($data['user_id']);
        abort_unless($other->isActive(), 404);

        $existing = Conversation::where('conversation_type', 'direct')
            ->whereHas('participants', fn($q) => $q->where('user_id', $me->id))
            ->whereHas('participants', fn($q) => $q->where('user_id', $other->id))
            ->first();

        if ($existing) {
            return $existing->load('users:users.id,users.name', 'users.profile:user_id,username,avatar_path');
        }

        $conversation = DB::transaction(function () use ($me, $other) {
            $c = Conversation::create(['conversation_type' => 'direct', 'created_by' => $me->id]);
            $c->participants()->createMany([
                ['user_id' => $me->id, 'joined_at' => now()],
                ['user_id' => $other->id, 'joined_at' => now()],
            ]);

            return $c;
        });

        return response()->json($conversation->load('users:users.id,users.name', 'users.profile:user_id,username,avatar_path'), 201);
    }

    public function show(Request $request, Conversation $conversation)
    {
        $this->ensureParticipant($request, $conversation);

        return $conversation->load('users:users.id,users.name', 'users.profile:user_id,username,avatar_path');
    }

    public static function ensureParticipant(Request $request, Conversation $conversation): void
    {
        // 404 (bukan 403) agar keberadaan percakapan orang lain tidak bocor (anti-IDOR).
        $user = $request->user();
        // Admin MIND-HUB boleh masuk ke grup mana pun untuk moderasi (chat pribadi tetap tertutup).
        $allowed = $user->isParticipantOf($conversation->id) || ($user->isAdmin() && $conversation->isGroup());
        abort_unless($allowed, 404);
    }
}
