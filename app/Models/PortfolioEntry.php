<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PortfolioEntry extends Model
{
    // user_id sengaja tidak mass-assignable dari request; selalu diisi controller.
    protected $fillable = ['user_id', 'source', 'source_id', 'is_public'];

    protected function casts(): array
    {
        return ['is_public' => 'boolean'];
    }
}
