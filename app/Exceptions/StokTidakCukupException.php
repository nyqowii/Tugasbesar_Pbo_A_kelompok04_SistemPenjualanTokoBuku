<?php

namespace App\Exceptions;

use App\Models\Buku;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Support\Facades\Validator as ValidatorFactory;
use Illuminate\Validation\ValidationException;

final class StokTidakCukupException extends ValidationException
{
    private function __construct(
        Validator $validator,
        public readonly int $bukuId,
        public readonly int $jumlahDiminta,
        public readonly int $stokTersedia,
    ) {
        parent::__construct($validator);
    }

    public static function forBook(Buku $buku, int $jumlahDiminta): self
    {
        $validator = ValidatorFactory::make([], []);
        $validator->errors()->add(
            'items',
            "Stok buku \"{$buku->judul}\" tidak cukup (sisa {$buku->stok})",
        );

        return new self($validator, (int) $buku->getKey(), $jumlahDiminta, (int) $buku->stok);
    }
}
