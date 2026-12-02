<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

/**
 * Satu jenis siaran generik ke saluran pribadi milik satu pengguna (private-user.{id}).
 * Berisi sinyal kecil saja (mis. "ada pesan baru di percakapan X"); data lengkapnya diambil aplikasi lewat API biasa,
 * jadi aturan otorisasi API tetap satu-satunya pintu data.
 */
class UserRealtimeEvent implements ShouldBroadcastNow
{
    public function __construct(
        public int $userId,
        public string $name,
        public array $payload = [],
    ) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('user.' . $this->userId)];
    }

    public function broadcastAs(): string
    {
        return $this->name;
    }

    public function broadcastWith(): array
    {
        return $this->payload;
    }
}
