<?php

namespace App\Exceptions;

use RuntimeException;

class KesalahanPelanggan extends RuntimeException
{
    public function __construct(string $message, public readonly int $statusHttp)
    {
        parent::__construct($message);
    }
}
