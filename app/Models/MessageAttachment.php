<?php

namespace App\Models;

use App\Casts\SafeEncrypted;
use Illuminate\Database\Eloquent\Model;

class MessageAttachment extends Model
{
    protected $fillable = [
        'message_id',
        'file_path',
        'original_name',
        'mime_type',
        'file_size',
        'file_deleted_at',
    ];

    // Lokasi berkas di server tidak perlu sampai ke aplikasi.
    protected $hidden = ['file_path'];

    protected $casts = [
        'file_deleted_at' => 'datetime',
        'original_name' => SafeEncrypted::class,
    ];

    public function message()
    {
        return $this->belongsTo(Message::class);
    }
}
