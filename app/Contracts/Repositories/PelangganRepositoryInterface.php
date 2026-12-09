<?php

namespace App\Contracts\Repositories;

use App\Models\Pelanggan;
use Illuminate\Database\Eloquent\Collection;

interface PelangganRepositoryInterface
{
    /**
     * @return Collection<int, Pelanggan>
     */
    public function all(): Collection;

    public function findById(int $id): ?Pelanggan;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Pelanggan;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Pelanggan $pelanggan, array $attributes): bool;

    public function delete(Pelanggan $pelanggan): bool;
}
