<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LearningPostAttachment extends Model
{
    protected $fillable = [
        'learning_post_id',
        'file_path',
        'file_name',
        'mime_type',
        'file_size'
    ];

    public function learningPost()
    {
        return $this->belongsTo(LearningPost::class);
    }
}
