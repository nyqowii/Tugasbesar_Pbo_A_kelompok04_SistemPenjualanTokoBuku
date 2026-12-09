<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class KategoriTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    public function test_bisa_membuat_kategori(): void
    {
        $this->postJson('/api/kategori/create', ['nama_kategori' => 'Fiksi'])
            ->assertStatus(201)
            ->assertJsonPath('data.nama_kategori', 'Fiksi');
    }

    public function test_nama_kategori_harus_unik(): void
    {
        Kategori::factory()->create(['nama_kategori' => 'Fiksi']);

        $this->postJson('/api/kategori/create', ['nama_kategori' => 'Fiksi'])
            ->assertStatus(422);
    }

    public function test_bisa_update_dan_hapus_kategori(): void
    {
        $kategori = Kategori::factory()->create(['nama_kategori' => 'Lama']);

        $this->putJson("/api/kategori/update/{$kategori->id_kategori}", ['nama_kategori' => 'Baru'])
            ->assertOk();
        $this->assertEquals('Baru', $kategori->fresh()->nama_kategori);

        $this->deleteJson("/api/kategori/delete/{$kategori->id_kategori}")->assertOk();
        $this->assertDatabaseMissing('kategori', ['id_kategori' => $kategori->id_kategori]);
    }
}
