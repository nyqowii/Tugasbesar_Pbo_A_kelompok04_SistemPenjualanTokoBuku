<?php

namespace App\Services;

use App\Contracts\Repositories\BukuRepositoryInterface;
use App\Exceptions\BukuTidakDitemukanException;
use App\Exceptions\HargaBukuTidakValidException;
use App\Models\Buku;
use Illuminate\Database\Eloquent\Collection;

class BukuService
{
    public function __construct(
        private readonly BukuRepositoryInterface $bukuRepository,
    ) {}

    /**
     * @return Collection<int, Buku>
     */
    public function all(?string $search = null, ?int $categoryId = null): Collection
    {
        return $this->bukuRepository->all($search, $categoryId);
    }

    public function findById(int $id): Buku
    {
        return $this->bukuRepository->findById($id)
            ?? throw new BukuTidakDitemukanException($id);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Buku
    {
        $this->assertValidPrice($attributes['harga'] ?? null);

        return $this->bukuRepository->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Buku $buku, array $attributes): bool
    {
        if (array_key_exists('harga', $attributes)) {
            $this->assertValidPrice($attributes['harga']);
        }

        return $this->bukuRepository->update($buku, $attributes);
    }

    public function delete(Buku $buku): bool
    {
        return $this->bukuRepository->delete($buku);
    }

    private function assertValidPrice(mixed $price): void
    {
        if (filter_var($price, FILTER_VALIDATE_INT) === false || (int) $price < 0) {
            throw new HargaBukuTidakValidException($price);
        }
    }
}
