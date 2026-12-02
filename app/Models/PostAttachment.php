<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PostAttachment extends Model
{
    protected $fillable = [
        'post_id',
        'file_path',
        'file_name',
        'mime_type',
        'file_size'
    ];

    public function post()
    {
        return $this->belongsTo(Post::class);
    }
}
