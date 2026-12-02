<?php

namespace App\Services;

use App\Events\UserRealtimeEvent;
use App\Models\ConversationParticipant;
use App\Models\Message;
use Illuminate\Support\Facades\Log;

/**
 * Menyiarkan kejadian chat ke pengguna terkait lewat Reverb.
 *
 * PENTING: kalau server Reverb mati, kegagalan siaran HANYA dicatat di log.
 * Mengirim pesan lewat REST tetap berhasil, dan aplikasi menyusul lewat muat-ulang biasa.
 */
class ChatBroadcaster
{
    /** Pesan baru -> semua peserta KECUALI pengirim. */
    public static function messageCreated(int $messageId): void
    {
        try {
            $m = Message::with([
                'sender:id,name',
                'attachments:id,message_id,original_name,mime_type,file_size',
            ])->find($messageId);

            if (! $m) {
                return;
            }

            $message = [
                'id' => $m->id,
                'conversation_id' => $m->conversation_id,
                'sender_id' => $m->sender_id,
                'sender' => $m->sender ? ['id' => $m->sender->id, 'name' => $m->sender->name] : null,
                'message_type' => $m->message_type,
                'body' => $m->body,
                'reply_to_message_id' => $m->reply_to_message_id,
                'sent_at' => $m->sent_at?->toIso8601String(),
                // Hanya metadata. Berkas diunduh lewat endpoint privat yang memeriksa peserta.
                'attachments' => $m->attachments->map(fn ($a) => [
                    'id' => $a->id,
                    'original_name' => $a->original_name,
                    'mime_type' => $a->mime_type,
                    'file_size' => $a->file_size,
                ])->all(),
            ];

            $recipients = ConversationParticipant::where('conversation_id', $m->conversation_id)
                ->when($m->sender_id, fn ($q) => $q->where('user_id', '!=', $m->sender_id))
                ->pluck('user_id');

            foreach ($recipients as $uid) {
                broadcast(new UserRealtimeEvent((int) $uid, 'message.created', [
                    'conversation_id' => $m->conversation_id,
                    'message' => $message,
                    'unread_in_conversation' => self::unreadIn((int) $uid, $m->conversation_id),
                    'total_unread' => self::totalUnread((int) $uid),
                ]));
            }
        } catch (\Throwable $e) {
            Log::warning('realtime.message_created_failed', ['error' => $e->getMessage()]);
        }
    }

    /** Percakapan dibaca -> peserta lain (centang dibaca) dan si pembaca sendiri (angka belum dibaca, semua perangkat). */
    public static function conversationRead(int $conversationId, int $readerId): void
    {
        try {
            $others = ConversationParticipant::where('conversation_id', $conversationId)
                ->where('user_id', '!=', $readerId)
                ->pluck('user_id');

            foreach ($others as $uid) {
                broadcast(new UserRealtimeEvent((int) $uid, 'conversation.read', [
                    'conversation_id' => $conversationId,
                    'reader_id' => $readerId,
                    'read_at' => now()->toIso8601String(),
                ]));
            }

            broadcast(new UserRealtimeEvent($readerId, 'unread.changed', [
                'conversation_id' => $conversationId,
                'unread_in_conversation' => self::unreadIn($readerId, $conversationId),
                'total_unread' => self::totalUnread($readerId),
            ]));
        } catch (\Throwable $e) {
            Log::warning('realtime.conversation_read_failed', ['error' => $e->getMessage()]);
        }
    }

    public static function unreadIn(int $userId, int $conversationId): int
    {
        return Message::where('conversation_id', $conversationId)
            ->where('sender_id', '!=', $userId)
            ->whereDoesntHave('reads', fn ($q) => $q->where('user_id', $userId))
            ->count();
    }

    public static function totalUnread(int $userId): int
    {
        return Message::whereIn(
            'conversation_id',
            ConversationParticipant::where('user_id', $userId)->select('conversation_id')
        )
            ->where('sender_id', '!=', $userId)
            ->whereDoesntHave('reads', fn ($q) => $q->where('user_id', $userId))
            ->count();
    }
}
