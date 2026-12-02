<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserSecuritySetting extends Model
{
    protected $table = 'user_security_settings';

    protected $primaryKey = 'user_id';
    public $incrementing = false;

    protected $fillable = [
        'user_id',
        'biometric_enabled',
        'biometric_secret_hash',
        'vault_reauth_enabled'
    ];

    protected $hidden = ['biometric_secret_hash'];

    protected function casts(): array
    {
        return [
            'biometric_enabled' => 'boolean',
            'vault_reauth_enabled' => 'boolean',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    const CREATED_AT = null;
}
