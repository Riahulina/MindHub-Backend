<?php

namespace App\Models;

use App\Casts\SafeEncrypted;
use Illuminate\Database\Eloquent\Model;

class AiMessage extends Model
{
    const UPDATED_AT = null;

    protected $fillable = [
        'ai_conversation_id',
        'role',
        'content',
        'token_usage'
    ];

    protected function casts(): array
    {
        return [
            'content' => SafeEncrypted::class,
        ];
    }

    public function conversation()
    {
        return $this->belongsTo(AiConversation::class, 'ai_conversation_id');
    }
}
