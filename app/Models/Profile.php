<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Profile extends Model
{
    protected $primaryKey = 'user_id';
    public $incrementing = false;

    protected $fillable = [
        'user_id',
        'username',
        'bio',
        'university',
        'major',
        'semester',
        'avatar_path',
        'profile_visibility'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
