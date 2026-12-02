<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'event',
        'ip_address',
        'user_agent',
        'metadata'
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Catat kejadian penting. JANGAN pernah memasukkan password, token,
     * isi dokumen pribadi, atau data biometrik mentah ke $metadata.
     */
    public static function record(string $event, ?int $userId = null, ?\Illuminate\Http\Request $request = null, array $metadata = []): self
    {
        return static::create([
            'user_id' => $userId,
            'event' => $event,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? substr((string) $request->userAgent(), 0, 500) : null,
            'metadata' => $metadata ?: null,
        ]);
    }
}
