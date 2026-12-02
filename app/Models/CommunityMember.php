<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommunityMember extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'community_id',
        'user_id',
        'status',
        'joined_at',
        'left_at'
    ];

    protected function casts(): array
    {
        return [
            'joined_at' => 'datetime',
            'left_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Keanggotaan komunitas berubah -> anggota grup komunitasnya ikut berubah.
        static::saved(fn (self $m) => \App\Services\CommunityGroups::syncMember($m));
    }

    public function community()
    {
        return $this->belongsTo(Community::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
