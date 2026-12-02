<?php

namespace App\Models;

use App\Casts\SafeEncrypted;
use Illuminate\Database\Eloquent\Model;

class Certificate extends Model
{
    protected $fillable = [
        'user_id',
        'title',
        'issuer',
        'issued_at',
        'credential_url',
        'file_path'
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'date',
            'credential_url' => SafeEncrypted::class,
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
