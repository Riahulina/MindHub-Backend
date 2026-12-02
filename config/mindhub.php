<?php

return [
    // Keputusan yang belum final di dokumen: apakah materi sharing User harus
    // disetujui Admin dulu? false = langsung tampil (bisa dilaporkan).
    'require_moderation' => env('MINDHUB_REQUIRE_MODERATION', false),

    // Batas upload (KB)
    'max_attachment_kb' => 5120,
    // Private Vault
    'vault_max_kb' => 10240,
    'vault_max_files' => 100,
    'vault_session_minutes' => 10,
    'vault_mimes' => ['pdf', 'jpg', 'jpeg', 'png', 'docx', 'xlsx', 'pptx', 'txt'],
    // Lampiran chat hanya dititipkan sebentar di server, jadi boleh lebih besar.
    'chat_max_attachment_kb' => 20480,
    // Lampiran untuk AI (dikirim ke penyedia AI lalu dibuang).
    'ai_attachment_mimes' => ['jpg', 'jpeg', 'png', 'pdf', 'txt'],

    'learning_attachment_mimes' => ['jpg', 'jpeg', 'png', 'pdf', 'zip', 'txt', 'md', 'docx', 'pptx', 'xlsx'],
    'chat_attachment_mimes' => ['jpg', 'jpeg', 'png', 'pdf', 'docx', 'pptx', 'xlsx', 'txt'],

    // AI Learning Assistant. Isi kunci di .env, JANGAN commit kuncinya.
    'ai' => [
        'provider' => env('AI_PROVIDER', 'gemini'),   // gemini (ada tier gratis) | anthropic (berbayar)

        'gemini' => [
            'api_key' => env('GEMINI_API_KEY'),
            'model' => env('GEMINI_MODEL', 'gemini-flash-lite-latest'),
            'max_output_tokens' => 2048,
        ],

        'api_key' => env('ANTHROPIC_API_KEY'),
        'model' => env('ANTHROPIC_MODEL', 'claude-haiku-5-5'),
        'max_tokens' => 1024,

        'history_limit' => 20,
        'daily_limit' => (int) env('AI_DAILY_LIMIT', 30),
        'timeout' => 45,
    ],


];
