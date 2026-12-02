<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Material extends Model
{
    protected $fillable = [
        'field_id',
        'roadmap_step_id',
        'created_by',
        'source_type',
        'title',
        'description',
        'content_type',
        'file_path',
        'external_url',
        'moderation_status',
        'published_at'
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
        ];
    }

    public function field()
    {
        return $this->belongsTo(Field::class);
    }

    public function step()
    {
        return $this->belongsTo(RoadmapStep::class, 'roadmap_step_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function progress()
    {
        return $this->hasMany(UserMaterialProgress::class);
    }

    public function scopeApproved($query)
    {
        return $query->where('moderation_status', 'approved');
    }

    public function scopeOfficial($query)
    {
        return $query->where('source_type', 'official');
    }
}
