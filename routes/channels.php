<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

/*
 * Channel pribadi per pengguna: "private-user.{id}".
 * Hanya pemiliknya yang boleh berlangganan. Autentikasi memakai token Sanctum milik aplikasi mobile.
 */

Broadcast::channel('user.{id}', function (User $user, int $id) {
    return (int) $user->id === (int) $id && $user->isActive();
}, ['guards' => ['sanctum']]);
