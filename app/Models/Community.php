<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Community extends Model
{
    protected $fillable = [
        'field_id',
        'name',
        'description',
        'is_active',
        'mode',
        'comments_enabled',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'comments_enabled' => 'boolean',
        ];
    }

    public function field()
    {
        return $this->belongsTo(Field::class);
    }

    public function memberships()
    {
        return $this->hasMany(CommunityMember::class);
    }

    public function members()
    {
        return $this->belongsToMany(User::class, 'community_members')->withPivot('status', 'joined_at', 'left_at');
    }

    public function posts()
    {
        return $this->hasMany(Post::class);
    }
}
