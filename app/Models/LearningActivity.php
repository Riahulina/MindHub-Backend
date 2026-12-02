<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LearningActivity extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'field_id',
        'material_id',
        'activity_type',
        'activity_reference_id',
        'activity_at',
        'metadata'
    ];

    protected function casts(): array
    {
        return [
            'activity_at' => 'datetime',
            'metadata' => 'array',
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

    public function material()
    {
        return $this->belongsTo(Material::class);
    }
}
