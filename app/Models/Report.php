<?php

namespace App\Models;

use App\Casts\SafeEncrypted;
use Illuminate\Database\Eloquent\Model;

class Report extends Model
{
    protected $fillable = [
        'reporter_id',
        'target_type',
        'target_id',
        'reason',
        'description',
        'status',
        'handled_by',
        'handled_at'
    ];

    protected function casts(): array
    {
        return [
            'handled_at' => 'datetime',
            'description' => SafeEncrypted::class,
        ];
    }

    public function reporter()
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function handler()
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    /**
     * Target laporan bersifat polimorfik. Daftarkan morph map di AppServiceProvider
     * (lihat README) agar `target_type` bernilai post|comment|learning_post|message|user.
     */
    public function target()
    {
        return $this->morphTo();
    }
}
