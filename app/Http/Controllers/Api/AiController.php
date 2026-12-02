<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\AiUnavailableException;
use App\Http\Controllers\Controller;
use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Services\AiAssistant;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AiController extends Controller
{
    public function __construct(private AiAssistant $ai) {}

    /** Riwayat percakapan AI milik sendiri. */
    public function index(Request $request)
    {
        return $request->user()->aiConversations()
            ->select('id', 'title', 'updated_at')
            ->latest('updated_at')
            ->paginate(30);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['context_field_id' => ['nullable', 'integer', 'exists:fields,id']]);

        $conversation = $request->user()->aiConversations()->create($data);

        return response()->json($conversation, 201);
    }

    public function show(Request $request, AiConversation $aiConversation)
    {
        $this->own($request, $aiConversation);

        return [
            'id' => $aiConversation->id,
            'title' => $aiConversation->title,
            'messages' => $aiConversation->messages()
                ->orderBy('id')
                ->limit(200)
                ->get(['id', 'role', 'content', 'created_at']),
        ];
    }

    public function send(Request $request, AiConversation $aiConversation)
    {
        $this->own($request, $aiConversation);
        $user = $request->user();

        $data = $request->validate([
            'content' => ['nullable', 'string', 'max:2000', 'required_without:attachment'],
            'attachment' => ['nullable', 'file', 'mimes:' . implode(',', config('mindhub.ai_attachment_mimes')), 'max:' . config('mindhub.max_attachment_kb'), 'required_without:content'],
        ]);

        // Lampiran hanya dibaca ke memori lalu diteruskan ke AI; tidak pernah disimpan di server.
        $file = $request->file('attachment');
        $attachment = null;
        $content = trim($data['content'] ?? '');
        if ($file) {
            $mime = (string) $file->getMimeType();
            $name = $file->getClientOriginalName();
            $raw = (string) file_get_contents($file->getRealPath());
            if (str_starts_with($mime, 'text/')) {
                // Berkas teks digabung ke pertanyaan (dibatasi agar tidak membengkak).
                $text = mb_substr($raw, 0, 60000);
                $content = ($content !== '' ? $content : 'Tolong jelaskan isi berkas ini.') . "\n\n[Isi berkas {$name}]\n" . $text;
            } else {
                $attachment = ['mime' => $mime, 'data' => base64_encode($raw), 'name' => $name];
                $content = ($content !== '' ? $content : 'Tolong jelaskan lampiran ini.');
            }
        }
        // Yang disimpan di riwayat hanya teks pertanyaan + nama berkas, bukan isi berkas.
        $stored = trim(($file ? '[Lampiran: ' . $file->getClientOriginalName() . "]\n" : '') . trim($data['content'] ?? ''));
        if ($stored === '') {
            $stored = '[Lampiran]';
        }

        if (! $this->ai->isConfigured()) {
            return response()->json(['message' => 'AI Assistant belum diaktifkan di server.'], 503);
        }

        // Batas harian per pengguna agar biaya API terkendali.
        $dailyLimit = (int) config('mindhub.ai.daily_limit', 100);
        $used = AiMessage::where('role', 'user')
            ->where('created_at', '>=', now()->startOfDay())
            ->whereHas('conversation', fn($q) => $q->where('user_id', $user->id))
            ->count();

        if ($used >= $dailyLimit) {
            return response()->json(['message' => "Batas {$dailyLimit} pesan AI per hari sudah tercapai. Coba lagi besok."], 429);
        }

        // Untuk panggilan AI, pesan terakhir memakai versi lengkap (termasuk isi berkas teks); riwayat memakai versi ringkas.
        $userMessage = $aiConversation->messages()->create(['role' => 'user', 'content' => $stored]);

        try {
            $out = $this->ai->reply($user, $aiConversation, $attachment, $content !== $stored ? $content : null);
        } catch (AiUnavailableException $e) {
            // Gagal: batalkan pesan agar pengguna bisa mengirim ulang tanpa duplikat.
            $userMessage->delete();

            return response()->json(['message' => $e->getMessage()], $e->status);
        } catch (\Throwable $e) {
            $userMessage->delete();

            return response()->json(['message' => 'AI sedang tidak tersedia. Coba lagi sebentar lagi.'], 502);
        }

        $assistantMessage = $aiConversation->messages()->create([
            'role' => 'assistant',
            'content' => $out['text'],
            'token_usage' => $out['tokens'],
        ]);

        if (! $aiConversation->title) {
            $aiConversation->title = Str::limit($stored, 40);
            $aiConversation->save();
        }
        $aiConversation->touch();

        return [
            'user_message' => $userMessage->only(['id', 'role', 'content', 'created_at']),
            'assistant_message' => $assistantMessage->only(['id', 'role', 'content', 'created_at']),
        ];
    }

    public function destroy(Request $request, AiConversation $aiConversation)
    {
        $this->own($request, $aiConversation);
        $aiConversation->delete();

        return response()->noContent();
    }

    private function own(Request $request, AiConversation $c): void
    {
        // 404 (bukan 403) agar keberadaan percakapan orang lain tidak bocor.
        abort_unless($c->user_id === $request->user()->id, 404);
    }
}
