<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Roadmap extends Model
{
    protected $fillable = [
        'field_id',
        'title',
        'description',
        'difficulty_level',
        'is_published',
        'created_by'
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
        ];
    }

    public function field()
    {
        return $this->belongsTo(Field::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function steps()
    {
        return $this->hasMany(RoadmapStep::class)->orderBy('step_order');
    }
}
