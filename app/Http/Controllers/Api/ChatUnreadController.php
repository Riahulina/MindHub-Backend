<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ChatUnreadController extends Controller
{
    /** Angka pesan belum dibaca: total dan per percakapan. Dipakai aplikasi saat dibuka / tersambung ulang. */
    public function index(Request $request)
    {
        $uid = $request->user()->id;

        $rows = Message::query()
            ->join('conversation_participants as cp', function ($j) use ($uid) {
                $j->on('cp.conversation_id', '=', 'messages.conversation_id')->where('cp.user_id', $uid);
            })
            ->where('messages.sender_id', '!=', $uid)
            ->whereNotExists(function ($q) use ($uid) {
                $q->select(DB::raw(1))->from('message_reads as mr')
                    ->whereColumn('mr.message_id', 'messages.id')
                    ->where('mr.user_id', $uid);
            })
            ->groupBy('messages.conversation_id')
            ->selectRaw('messages.conversation_id as cid, count(*) as c')
            ->pluck('c', 'cid')
            ->map(fn ($v) => (int) $v);

        return ['total' => (int) $rows->sum(), 'conversations' => $rows];
    }
}
