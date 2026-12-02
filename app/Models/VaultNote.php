<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Catatan pribadi di Private Vault. Judul dan isi tersimpan terenkripsi (AES) di database. */
class VaultNote extends Model
{
    protected $fillable = ['user_id', 'title', 'body'];

    protected function casts(): array
    {
        return [
            'title' => 'encrypted',
            'body' => 'encrypted',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
