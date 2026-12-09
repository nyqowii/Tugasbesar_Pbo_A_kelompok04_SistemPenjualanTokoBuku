<?php

namespace App\Repositories;

use App\Contracts\Repositories\BukuRepositoryInterface;
use App\Models\Buku;
use Illuminate\Database\Eloquent\Collection;

class InMemoryBukuRepository implements BukuRepositoryInterface
{
    /**
     * @var array<int, Buku>
     */
    private array $books = [];

    private int $nextId = 1;

    /**
     * @param  array<int, Buku>  $books
     */
    public function __construct(array $books = [])
    {
        foreach ($books as $book) {
            $id = (int) ($book->getKey() ?? $this->nextId);
            $book->setAttribute('id_buku', $id);
            $this->books[$id] = $book;
            $this->nextId = max($this->nextId, $id + 1);
        }
    }

    /**
     * @return Collection<int, Buku>
     */
    public function all(?string $search = null, ?int $categoryId = null): Collection
    {
        $books = collect($this->books)
            ->filter(function (Buku $book) use ($search, $categoryId): bool {
                $matchesSearch = $search === null || $search === ''
                    || mb_stripos((string) $book->judul, $search) !== false
                    || mb_stripos((string) $book->penulis, $search) !== false
                    || mb_stripos((string) $book->isbn, $search) !== false;
                $matchesCategory = $categoryId === null
                    || (int) $book->id_kategori === $categoryId;

                return $matchesSearch && $matchesCategory;
            })
            ->values()
            ->all();

        return new Collection($books);
    }

    public function findById(int $id): ?Buku
    {
        return $this->books[$id] ?? null;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Buku
    {
        $book = (new Buku)->fill($attributes);
        $book->setAttribute('id_buku', $this->nextId++);
        $this->books[$book->id_buku] = $book;

        return $book;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Buku $buku, array $attributes): bool
    {
        $id = (int) $buku->getKey();

        if (! isset($this->books[$id])) {
            return false;
        }

        $this->books[$id]->fill($attributes);

        return true;
    }

    public function delete(Buku $buku): bool
    {
        $id = (int) $buku->getKey();

        if (! isset($this->books[$id])) {
            return false;
        }

        unset($this->books[$id]);

        return true;
    }
}
