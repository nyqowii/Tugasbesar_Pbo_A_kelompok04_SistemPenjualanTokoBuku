<?php

namespace Tests\Unit\Services;

use App\Exceptions\BukuTidakDitemukanException;
use App\Exceptions\HargaBukuTidakValidException;
use App\Models\Buku;
use App\Repositories\InMemoryBukuRepository;
use App\Services\BukuService;
use PHPUnit\Framework\TestCase;

class BukuServiceTest extends TestCase
{
    public function test_returns_books_matching_search_and_category_filters(): void
    {
        $matchingBook = $this->makeBook(1, 'Laravel Dasar', 2);
        $otherBook = $this->makeBook(2, 'PHP Lanjutan', 2);
        $repository = new InMemoryBukuRepository([$matchingBook, $otherBook]);
        $service = new BukuService($repository);

        $books = $service->all('laravel', 2);

        $this->assertCount(1, $books);
        $this->assertSame($matchingBook, $books->first());
    }

    public function test_returns_empty_collection_when_filters_match_no_books(): void
    {
        $repository = new InMemoryBukuRepository([$this->makeBook(1, 'Laravel Dasar', 2)]);
        $service = new BukuService($repository);

        $this->assertCount(0, $service->all('Java', 2));
    }

    public function test_finds_book_by_id(): void
    {
        $book = $this->makeBook(12, 'Laravel Dasar', 2);
        $service = new BukuService(new InMemoryBukuRepository([$book]));

        $this->assertSame($book, $service->findById(12));
    }

    public function test_missing_book_exception_contains_requested_id(): void
    {
        $service = new BukuService(new InMemoryBukuRepository);

        try {
            $service->findById(45);
            $this->fail('Expected a missing-book exception.');
        } catch (BukuTidakDitemukanException $exception) {
            $this->assertSame(45, $exception->bukuId);
            $this->assertSame(['buku_id' => 45], $exception->context());
        }
    }

    public function test_creates_book_with_valid_price(): void
    {
        $service = new BukuService(new InMemoryBukuRepository);

        $book = $service->create([
            'judul' => 'Laravel Dasar',
            'harga' => 50000,
            'stok' => 3,
        ]);

        $this->assertSame(1, $book->id_buku);
        $this->assertSame('Laravel Dasar', $book->judul);
        $this->assertSame(50000, $book->harga);
    }

    public function test_rejects_negative_price_and_preserves_invalid_value(): void
    {
        $service = new BukuService(new InMemoryBukuRepository);

        try {
            $service->create(['harga' => -10]);
            $this->fail('Expected an invalid-price exception.');
        } catch (HargaBukuTidakValidException $exception) {
            $this->assertSame(-10, $exception->harga);
            $this->assertSame(['harga' => -10], $exception->context());
        }
    }

    public function test_updates_book_attributes_when_price_is_valid(): void
    {
        $book = $this->makeBook(1, 'Judul Lama', 2);
        $service = new BukuService(new InMemoryBukuRepository([$book]));

        $updated = $service->update($book, ['judul' => 'Judul Baru', 'harga' => 75000]);

        $this->assertTrue($updated);
        $this->assertSame('Judul Baru', $book->judul);
        $this->assertSame(75000, $book->harga);
    }

    public function test_rejects_invalid_updated_price_without_changing_book(): void
    {
        $book = $this->makeBook(1, 'Judul', 2, 30000);
        $service = new BukuService(new InMemoryBukuRepository([$book]));

        try {
            $service->update($book, ['harga' => 'bukan angka']);
            $this->fail('Expected an invalid-price exception.');
        } catch (HargaBukuTidakValidException $exception) {
            $this->assertSame('bukan angka', $exception->harga);
            $this->assertSame(30000, $book->harga);
        }
    }

    public function test_deletes_book_from_repository(): void
    {
        $book = $this->makeBook(1, 'Laravel Dasar', 2);
        $repository = new InMemoryBukuRepository([$book]);
        $service = new BukuService($repository);

        $deleted = $service->delete($book);

        $this->assertTrue($deleted);
        $this->assertNull($repository->findById(1));
    }

    private function makeBook(int $id, string $title, int $categoryId, int $price = 50000): Buku
    {
        return (new Buku)->forceFill([
            'id_buku' => $id,
            'judul' => $title,
            'id_kategori' => $categoryId,
            'harga' => $price,
            'isbn' => "9780000000{$id}",
            'penulis' => 'Penulis',
            'stok' => 5,
        ]);
    }
}
