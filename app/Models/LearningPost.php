<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LearningPost extends Model
{
    protected $fillable = [
        'user_id',
        'field_id',
        'post_type',
        'title',
        'content',
        'status',
        'published_at'
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function field()
    {
        return $this->belongsTo(Field::class);
    }

    public function attachments()
    {
        return $this->hasMany(LearningPostAttachment::class);
    }

    public function likes()
    {
        return $this->belongsToMany(User::class, 'learning_post_likes');
    }

    public function bookmarks()
    {
        return $this->belongsToMany(User::class, 'post_bookmarks');
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }
}
