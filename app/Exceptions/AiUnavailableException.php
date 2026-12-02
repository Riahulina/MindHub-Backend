<?php

namespace App\Exceptions;

use RuntimeException;

/** Kegagalan AI yang pesannya aman ditampilkan ke pengguna. */
class AiUnavailableException extends RuntimeException
{
    public function __construct(string $message, public int $status = 502)
    {
        parent::__construct($message);
    }
}
