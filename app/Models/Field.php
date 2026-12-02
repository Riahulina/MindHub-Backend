<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Field extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'icon',
        'is_active'
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function roadmaps()
    {
        return $this->hasMany(Roadmap::class);
    }

    public function materials()
    {
        return $this->hasMany(Material::class);
    }

    public function communities()
    {
        return $this->hasMany(Community::class);
    }

    public function learningPosts()
    {
        return $this->hasMany(LearningPost::class);
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'user_fields')->withPivot('selected_at');
    }
}
