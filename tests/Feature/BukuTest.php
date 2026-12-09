<?php

namespace Tests\Feature;

use App\Models\Buku;
use App\Models\Kategori;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BukuTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    public function test_bisa_membuat_buku(): void
    {
        $kategori = Kategori::factory()->create();

        $this->postJson('/api/buku/create', [
            'isbn' => '9780000000001',
            'judul' => 'Laravel Dasar',
            'penulis' => 'Penulis',
            'id_kategori' => $kategori->id_kategori,
            'harga' => 50000,
            'stok' => 10,
        ])
            ->assertStatus(201)
            ->assertJsonPath('data.judul', 'Laravel Dasar');
    }

    public function test_isbn_buku_harus_unik(): void
    {
        $buku = Buku::factory()->create(['isbn' => '9780000000002']);

        $this->postJson('/api/buku/create', [
            'isbn' => $buku->isbn,
            'judul' => 'Judul',
            'penulis' => 'Penulis',
            'id_kategori' => $buku->id_kategori,
            'harga' => 10000,
            'stok' => 1,
        ])
            ->assertStatus(422);
    }

    public function test_bisa_update_dan_hapus_buku(): void
    {
        $buku = Buku::factory()->create(['judul' => 'Judul Lama']);

        $this->putJson("/api/buku/update/{$buku->id_buku}", ['judul' => 'Judul Baru'])
            ->assertOk();
        $this->assertEquals('Judul Baru', $buku->fresh()->judul);

        $this->deleteJson("/api/buku/delete/{$buku->id_buku}")->assertOk();
        $this->assertDatabaseMissing('buku', ['id_buku' => $buku->id_buku]);
    }

    public function test_buku_yang_tidak_ditemukan_mengembalikan_404(): void
    {
        $this->getJson('/api/buku/get/999')
            ->assertNotFound()
            ->assertJsonPath('message', 'Buku dengan ID 999 tidak ditemukan.');
    }

    public function test_indeks_buku_menerapkan_filter_judul_dan_kategori(): void
    {
        $category = Kategori::factory()->create();
        $otherCategory = Kategori::factory()->create();
        $matchingBook = Buku::factory()->create([
            'id_kategori' => $category->id_kategori,
            'judul' => 'Laravel Dasar',
        ]);
        Buku::factory()->create([
            'id_kategori' => $category->id_kategori,
            'judul' => 'Panduan PHP',
        ]);
        Buku::factory()->create([
            'id_kategori' => $otherCategory->id_kategori,
            'judul' => 'Laravel Lanjutan',
        ]);

        $this->getJson("/api/buku/get?search=Laravel&id_kategori={$category->id_kategori}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id_buku', $matchingBook->id_buku);
    }
}
