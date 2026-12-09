<?php

namespace App\Exceptions;

final class HargaBukuTidakValidException extends BukuException
{
    public function __construct(public readonly mixed $harga)
    {
        $displayPrice = is_scalar($harga) || $harga === null
            ? var_export($harga, true)
            : get_debug_type($harga);

        parent::__construct("Harga buku tidak valid: {$displayPrice}.");
    }

    /**
     * @return array<string, mixed>
     */
    public function context(): array
    {
        return ['harga' => $this->harga];
    }
}
