<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/**
 * Enkripsi AES (Laravel Crypt) saat disimpan, dekripsi otomatis saat dibaca.
 * "Aman terhadap data lama": nilai lama yang masih teks biasa dikembalikan apa adanya,
 * jadi pesan lama tidak error sebelum sempat dienkripsi oleh chat:encrypt-existing.
 */
class SafeEncrypted implements CastsAttributes
{
    public function get($model, string $key, $value, array $attributes)
    {
        if ($value === null || $value === '') {
            return $value;
        }

        try {
            return Crypt::decryptString($value);
        } catch (DecryptException) {
            return $value; // data lama (teks biasa)
        }
    }

    public function set($model, string $key, $value, array $attributes)
    {
        if ($value === null || $value === '') {
            return $value;
        }

        return Crypt::encryptString((string) $value);
    }
}
