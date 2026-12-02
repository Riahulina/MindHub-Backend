<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RoadmapStep extends Model
{
    protected $fillable = [
        'roadmap_id',
        'title',
        'description',
        'step_order',
        'estimated_hours'
    ];

    public function roadmap()
    {
        return $this->belongsTo(Roadmap::class);
    }

    public function materials()
    {
        return $this->hasMany(Material::class);
    }
}
