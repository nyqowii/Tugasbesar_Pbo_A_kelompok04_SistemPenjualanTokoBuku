<?php

namespace App\Repositories;

use App\Contracts\Repositories\BukuRepositoryInterface;
use App\Models\Buku;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class EloquentBukuRepository implements BukuRepositoryInterface
{
    /**
     * @return Collection<int, Buku>
     */
    public function all(?string $search = null, ?int $categoryId = null): Collection
    {
        $query = Buku::query()->with('kategori');

        if ($search !== null && $search !== '') {
            $searchPattern = '%'.$search.'%';

            $query->where(function (Builder $builder) use ($searchPattern): void {
                $builder->where('judul', 'like', $searchPattern)
                    ->orWhere('penulis', 'like', $searchPattern)
                    ->orWhere('isbn', 'like', $searchPattern);
            });
        }

        if ($categoryId !== null) {
            $query->where('id_kategori', $categoryId);
        }

        return $query->get();
    }

    public function findById(int $id): ?Buku
    {
        return Buku::with('kategori')->find($id);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Buku
    {
        return Buku::create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Buku $buku, array $attributes): bool
    {
        return $buku->update($attributes);
    }

    public function delete(Buku $buku): bool
    {
        return (bool) $buku->delete();
    }
}
