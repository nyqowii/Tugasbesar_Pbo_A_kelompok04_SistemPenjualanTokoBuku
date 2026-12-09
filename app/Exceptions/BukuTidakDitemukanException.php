<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class BukuTidakDitemukanException extends BukuException
{
    public function __construct(public readonly int $bukuId)
    {
        parent::__construct("Buku dengan ID {$bukuId} tidak ditemukan.");
    }

    /**
     * @return array<string, mixed>
     */
    public function context(): array
    {
        return ['buku_id' => $this->bukuId];
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json(['message' => $this->getMessage()], 404);
    }
}
