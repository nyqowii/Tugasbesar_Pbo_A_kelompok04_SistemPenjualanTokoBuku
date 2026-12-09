<?php

namespace App\Contracts\Repositories;

use App\Models\Transaksi;
use Illuminate\Database\Eloquent\Collection;

interface TransaksiRepositoryInterface
{
    /**
     * @return Collection<int, Transaksi>
     */
    public function all(): Collection;

    public function findById(int $id): ?Transaksi;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Transaksi;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Transaksi $transaksi, array $attributes): bool;

    public function delete(Transaksi $transaksi): bool;
}
