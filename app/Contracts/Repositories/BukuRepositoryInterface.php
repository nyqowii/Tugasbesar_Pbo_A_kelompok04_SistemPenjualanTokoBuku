<?php

namespace App\Contracts\Repositories;

use App\Models\Buku;
use Illuminate\Database\Eloquent\Collection;

interface BukuRepositoryInterface
{
    /**
     * @return Collection<int, Buku>
     */
    public function all(?string $search = null, ?int $categoryId = null): Collection;

    public function findById(int $id): ?Buku;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Buku;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Buku $buku, array $attributes): bool;

    public function delete(Buku $buku): bool;
}
