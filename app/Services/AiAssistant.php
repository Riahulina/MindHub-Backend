<?php

namespace App\Services;

use App\Exceptions\AiUnavailableException;
use App\Models\AiConversation;
use App\Models\Field;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Pembungkus panggilan ke penyedia AI. Dipanggil HANYA dari server:
 * API key tidak pernah dikirim ke aplikasi mobile.
 *
 * Penyedia dipilih lewat AI_PROVIDER di .env:
 *   gemini    (default, ada tier gratis)
 *   anthropic (berbayar)
 */
class AiAssistant
{
    public function provider(): string
    {
        return config('mindhub.ai.provider', 'gemini') === 'anthropic' ? 'anthropic' : 'gemini';
    }

    public function isConfigured(): bool
    {
        return $this->provider() === 'anthropic'
            ? filled(config('mindhub.ai.api_key'))
            : filled(config('mindhub.ai.gemini.api_key'));
    }

    /**
     * @param  array{mime: string, data: string, name: string}|null  $attachment  data = base64; hanya untuk pesan terakhir, tidak disimpan.
     * @return array{text: string, tokens: int}
     */
    public function reply(User $user, AiConversation $conversation, ?array $attachment = null, ?string $lastContent = null): array
    {
        $limit = (int) config('mindhub.ai.history_limit', 20);
        $history = $conversation->messages()->latest('id')->limit($limit)->get()->reverse()->values();

        $messages = [];
        foreach ($history as $m) {
            // Riwayat yang dipotong harus diawali pesan pengguna.
            if (empty($messages) && $m->role !== 'user') {
                continue;
            }
            $messages[] = ['role' => $m->role, 'content' => $m->content];
        }

        // Pesan terakhir memakai versi lengkap (mis. isi berkas teks) yang tidak disimpan di riwayat.
        if ($lastContent !== null && ! empty($messages)) {
            $messages[count($messages) - 1]['content'] = $lastContent;
        }

        // Lampiran hanya menempel pada pesan pengguna terakhir.
        if ($attachment && ! empty($messages)) {
            $messages[count($messages) - 1]['attachment'] = $attachment;
        }

        $system = $this->systemPrompt($user, $conversation);

        return $this->provider() === 'anthropic'
            ? $this->viaAnthropic($system, $messages)
            : $this->viaGemini($system, $messages);
    }

    private function viaGemini(string $system, array $messages): array
    {
        $model = config('mindhub.ai.gemini.model', 'gemini-flash-lite-latest');

        $res = Http::withHeaders(['x-goog-api-key' => config('mindhub.ai.gemini.api_key')])
            ->timeout((int) config('mindhub.ai.timeout', 45))
            ->acceptJson()
            ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", [
                'system_instruction' => ['parts' => [['text' => $system]]],
                'contents' => array_map(function ($m) {
                    $parts = [['text' => $m['content']]];
                    if (! empty($m['attachment'])) {
                        $parts[] = ['inline_data' => ['mime_type' => $m['attachment']['mime'], 'data' => $m['attachment']['data']]];
                    }

                    return ['role' => $m['role'] === 'assistant' ? 'model' : 'user', 'parts' => $parts];
                }, $messages),
                'generationConfig' => [
                    'maxOutputTokens' => (int) config('mindhub.ai.gemini.max_output_tokens', 2048),
                ],
            ]);

        if ($res->status() === 429) {
            throw new AiUnavailableException('Batas pemakaian AI gratis sedang tercapai. Coba lagi beberapa menit lagi.', 429);
        }

        if ($res->failed()) {
            // Catat status saja; isi percakapan pengguna tidak boleh masuk log.
            Log::warning('ai.gemini_failed', ['status' => $res->status(), 'error' => $res->json('error.status')]);
            throw new AiUnavailableException('AI sedang tidak tersedia. Coba lagi sebentar lagi.', 502);
        }

        $parts = $res->json('candidates.0.content.parts', []);
        $text = trim(collect($parts)
            ->filter(fn($p) => isset($p['text']) && empty($p['thought']))
            ->pluck('text')
            ->implode(''));

        if ($text === '') {
            Log::warning('ai.gemini_empty', [
                'finish' => $res->json('candidates.0.finishReason'),
                'block' => $res->json('promptFeedback.blockReason'),
            ]);
            throw new AiUnavailableException('AI tidak bisa menjawab pertanyaan itu. Coba ubah pertanyaannya.', 502);
        }

        return ['text' => $text, 'tokens' => (int) $res->json('usageMetadata.totalTokenCount', 0)];
    }

    private function viaAnthropic(string $system, array $messages): array
    {
        $res = Http::withHeaders([
            'x-api-key' => config('mindhub.ai.api_key'),
            'anthropic-version' => '2023-06-01',
        ])
            ->timeout((int) config('mindhub.ai.timeout', 45))
            ->acceptJson()
            ->post('https://api.anthropic.com/v1/messages', [
                'model' => config('mindhub.ai.model'),
                'max_tokens' => (int) config('mindhub.ai.max_tokens', 1024),
                'system' => $system,
                'messages' => array_map(function ($m) {
                    if (empty($m['attachment'])) {
                        return ['role' => $m['role'], 'content' => $m['content']];
                    }
                    $att = $m['attachment'];
                    $block = $att['mime'] === 'application/pdf'
                        ? ['type' => 'document', 'source' => ['type' => 'base64', 'media_type' => 'application/pdf', 'data' => $att['data']]]
                        : ['type' => 'image', 'source' => ['type' => 'base64', 'media_type' => $att['mime'], 'data' => $att['data']]];

                    return ['role' => $m['role'], 'content' => [$block, ['type' => 'text', 'text' => $m['content']]]];
                }, $messages),
            ]);

        if ($res->status() === 429) {
            throw new AiUnavailableException('AI sedang sibuk. Coba lagi beberapa menit lagi.', 429);
        }

        if ($res->failed()) {
            Log::warning('ai.anthropic_failed', ['status' => $res->status(), 'type' => $res->json('error.type')]);
            throw new AiUnavailableException('AI sedang tidak tersedia. Coba lagi sebentar lagi.', 502);
        }

        $text = trim(collect($res->json('content', []))->where('type', 'text')->pluck('text')->implode("\n"));

        if ($text === '') {
            throw new AiUnavailableException('AI tidak bisa menjawab pertanyaan itu. Coba ubah pertanyaannya.', 502);
        }

        return ['text' => $text, 'tokens' => (int) $res->json('usage.input_tokens', 0) + (int) $res->json('usage.output_tokens', 0)];
    }

    private function systemPrompt(User $user, AiConversation $conversation): string
    {
        // Hanya nama bidang yang dikirim; tidak ada email, nama lengkap, atau data pribadi lain.
        $fields = $user->fields()->pluck('fields.name')->implode(', ');
        $context = $conversation->context_field_id
            ? Field::whereKey($conversation->context_field_id)->value('name')
            : null;

        $lines = [
            'Kamu adalah AI Learning Assistant di aplikasi MIND-HUB, platform belajar untuk mahasiswa Informatika.',
            'Tugasmu: menjelaskan konsep, menyusun rencana belajar, dan membimbing debugging.',
            'Aturan:',
            '- Jawab dalam bahasa Indonesia, kecuali pengguna memakai bahasa lain.',
            '- Singkat, jelas, dan ramah. Beri contoh bila membantu.',
            '- Bila diminta mengerjakan tugas, bimbing langkah-langkahnya dan jelaskan alasannya, jangan hanya menyalin jawaban jadi.',
            '- Tulis teks biasa tanpa heading atau huruf tebal markdown. Pakai tanda "-" untuk daftar dan blok ``` untuk kode.',
            '- Jangan meminta atau menerima password, token, atau data pribadi. Ingatkan pengguna bila mereka mengirimkannya.',
            '- Kamu hanya bisa melihat lampiran (foto, PDF, teks) yang dikirim bersama pesan terakhir. Lampiran dari pesan sebelumnya sudah tidak ada. Kamu tidak bisa melihat dokumen pribadi atau data akun pengguna. Jangan berpura-pura bisa.',
            '- Bila tidak yakin, katakan terus terang.',
        ];

        if ($fields !== '') {
            $lines[] = 'Bidang yang diminati pengguna: ' . $fields . '.';
        }
        if ($context) {
            $lines[] = 'Fokus percakapan ini: ' . $context . '.';
        }

        return implode("\n", $lines);
    }
}
