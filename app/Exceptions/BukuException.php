<?php

namespace App\Exceptions;

use RuntimeException;

abstract class BukuException extends RuntimeException
{
    /**
     * @return array<string, mixed>
     */
    abstract public function context(): array;
}
