<?php

namespace App\Contracts\Repositories;

use App\Models\Kategori;
use Illuminate\Database\Eloquent\Collection;

interface KategoriRepositoryInterface
{
    /**
     * @return Collection<int, Kategori>
     */
    public function all(): Collection;

    public function findById(int $id): ?Kategori;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Kategori;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Kategori $kategori, array $attributes): bool;

    public function delete(Kategori $kategori): bool;
}
