<?php

namespace App\Models;

use App\Casts\SafeEncrypted;
use Illuminate\Database\Eloquent\Model;

class PortfolioProject extends Model
{
    protected $fillable = [
        'user_id',
        'title',
        'description',
        'project_url',
        'repository_url',
        'image_path'
    ];

    protected function casts(): array
    {
        return [
            'description' => SafeEncrypted::class,
            'project_url' => SafeEncrypted::class,
            'repository_url' => SafeEncrypted::class,
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
