<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageRead;
use App\Services\FileCrypt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class MessageController extends Controller
{
    public function index(Request $request, Conversation $conversation)
    {
        ConversationController::ensureParticipant($request, $conversation);

        $uid = $request->user()->id;

        return $conversation->messages()
            ->with(['sender:id,name', 'attachments:id,message_id,original_name,mime_type,file_size,file_deleted_at', 'replyTo:id,body,sender_id'])
            // true bila lawan bicara sudah membaca pesan ini (untuk centang dua)
            ->withExists(['reads as read_by_other' => fn($q) => $q->where('user_id', '!=', $uid)])
            ->orderByDesc('sent_at')
            ->orderByDesc('id')
            ->paginate(40);
    }

    public function store(Request $request, Conversation $conversation)
    {
        ConversationController::ensureParticipant($request, $conversation);

        $data = $request->validate([
            'body' => ['nullable', 'string', 'max:5000', 'required_without:attachment'],
            'reply_to_message_id' => ['nullable', 'integer', 'exists:messages,id'],
            'attachment' => ['nullable', 'file', 'mimes:' . implode(',', config('mindhub.chat_attachment_mimes')), 'max:' . config('mindhub.chat_max_attachment_kb', 20480), 'required_without:body'],
        ]);

        if (! empty($data['reply_to_message_id'])) {
            $ok = Message::where('id', $data['reply_to_message_id'])->where('conversation_id', $conversation->id)->exists();
            abort_unless($ok, 422, 'Pesan yang dibalas tidak ada di percakapan ini.');
        }

        $message = DB::transaction(function () use ($request, $data, $conversation) {
            $file = $request->file('attachment');
            $isImage = $file && str_starts_with((string) $file->getMimeType(), 'image/');

            $m = Message::create([
                'conversation_id' => $conversation->id,
                'sender_id' => $request->user()->id,
                'message_type' => $file ? ($isImage ? 'image' : 'document') : 'text',
                'body' => $data['body'] ?? null,
                'reply_to_message_id' => $data['reply_to_message_id'] ?? null,
                'sent_at' => now(),
            ]);

            if ($file) {
                // Disk 'local' = private (tidak bisa diakses lewat URL publik), nama acak,
                // dan isi berkas dienkripsi (AES-256-GCM) sebelum ditulis ke disk.
                $m->attachments()->create([
                    'file_path' => FileCrypt::storeUploaded($file, 'chat/' . $conversation->id),
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType(),
                    'file_size' => $file->getSize(),
                ]);
            }

            return $m;
        });

        return response()->json($message->load('attachments', 'sender:id,name'), 201);
    }

    /** Tandai semua pesan lawan bicara sebagai terbaca. */
    public function markRead(Request $request, Conversation $conversation)
    {
        ConversationController::ensureParticipant($request, $conversation);
        $uid = $request->user()->id;

        // Admin yang hanya memoderasi (bukan anggota) tidak boleh meninggalkan tanda "dibaca".
        if (! $request->user()->isParticipantOf($conversation->id)) {
            return ['marked' => 0];
        }

        $unread = Message::where('conversation_id', $conversation->id)
            ->where('sender_id', '!=', $uid)
            ->whereDoesntHave('reads', fn($q) => $q->where('user_id', $uid))
            ->pluck('id');

        MessageRead::insert($unread->map(fn($id) => [
            'message_id' => $id,
            'user_id' => $uid,
            'read_at' => now(),
        ])->all());

        $conversation->participants()->where('user_id', $uid)->update(['last_read_at' => now()]);

        return ['marked' => $unread->count()];
    }

    /** Unduh lampiran: hanya peserta percakapan, selama berkas masih dititipkan di server. */
    public function downloadAttachment(Request $request, Message $message, int $attachmentId)
    {
        abort_unless($request->user()->isParticipantOf($message->conversation_id), 404);

        $att = $message->attachments()->findOrFail($attachmentId);

        if ($att->file_deleted_at || ! Storage::disk('local')->exists($att->file_path)) {
            return response()->json(['message' => 'Berkas sudah tidak tersedia.'], 410);
        }

        // Didekripsi saat dikirim ke penerima. Berkas lama yang belum terenkripsi tetap bisa diunduh.
        return FileCrypt::download($att->file_path, $att->original_name, $att->mime_type);
    }

    /**
     * Penerima memberi tahu bahwa berkas sudah tersimpan di HP-nya: server menghapus titipan berkas
     * (pesan tetap ada). Pengirim sendiri tidak memicu penghapusan.
     */
    public function attachmentReceived(Request $request, Message $message, int $attachmentId)
    {
        abort_unless($request->user()->isParticipantOf($message->conversation_id), 404);

        $att = $message->attachments()->findOrFail($attachmentId);

        $uid = $request->user()->id;
        if ($message->sender_id !== $uid && ! $att->file_deleted_at) {
            $conv = $message->conversation;
            if ($conv && $conv->isGroup()) {
                // Grup: simpan tanda terima; hapus berkas setelah semua anggota lain menerimanya.
                DB::table('message_attachment_receipts')->insertOrIgnore([
                    'message_attachment_id' => $att->id, 'user_id' => $uid, 'received_at' => now(),
                ]);
                $others = $conv->participants()->where('user_id', '!=', $message->sender_id)->pluck('user_id');
                $done = DB::table('message_attachment_receipts')
                    ->where('message_attachment_id', $att->id)->whereIn('user_id', $others)->count();
                $delete = $done >= $others->count();
            } else {
                $delete = true;
            }

            if ($delete) {
                Storage::disk('local')->delete($att->file_path);
                $att->update(['file_deleted_at' => now()]);
            }
        }

        return response()->noContent();
    }

    /** Hapus pesan milik sendiri (soft delete). */
    public function destroy(Request $request, Message $message)
    {
        $user = $request->user();
        $isModerator = $user->isAdmin() && $message->conversation?->isGroup();
        abort_unless($user->isParticipantOf($message->conversation_id) || $isModerator, 404);
        abort_unless($message->sender_id === $user->id || $isModerator, 403, 'Hanya pengirim yang dapat menghapus pesan.');

        $message->delete();

        return response()->noContent();
    }
}
