<?php

namespace App\Models;

use App\Casts\SafeEncrypted;
use Illuminate\Database\Eloquent\Model;

class AiConversation extends Model
{
    protected $fillable = [
        'user_id',
        'title',
        'context_field_id'
    ];

    protected function casts(): array
    {
        return [
            'title' => SafeEncrypted::class,
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function contextField()
    {
        return $this->belongsTo(Field::class, 'context_field_id');
    }

    public function messages()
    {
        return $this->hasMany(AiMessage::class);
    }
}
