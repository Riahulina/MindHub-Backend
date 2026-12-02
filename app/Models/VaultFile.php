<?php

namespace App\Models;

use App\Casts\SafeEncrypted;
use Illuminate\Database\Eloquent\Model;

class VaultFile extends Model
{
    protected $fillable = [
        'user_id',
        'original_name',
        'encrypted_path',
        'mime_type',
        'file_size',
        'encryption_version'
    ];

    protected $hidden = [
        'encrypted_path'
    ];

    protected function casts(): array
    {
        return [
            'original_name' => SafeEncrypted::class,
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
