<?php

namespace Tests\Feature;

use App\Enums\StatusTransaksi;
use App\Exceptions\StokTidakCukupException;
use App\Models\Buku;
use App\Models\Pelanggan;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TransaksiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    public function test_transaksi_baru_memiliki_status_pending(): void
    {
        $pelanggan = Pelanggan::factory()->create();
        $buku = Buku::factory()->create(['stok' => 2]);

        $response = $this->postJson('/api/transaksi/create', $this->payload($pelanggan, [
            ['id_buku' => $buku->id_buku, 'jumlah' => 1],
        ]))->assertCreated()
            ->assertJsonPath('data.status', StatusTransaksi::Pending->value);

        $transaksi = Transaksi::findOrFail($response->json('data.id_transaksi'));

        $this->assertSame(StatusTransaksi::Pending, $transaksi->status);
    }

    public function test_transaksi_pending_dapat_diubah_menjadi_selesai(): void
    {
        $pelanggan = Pelanggan::factory()->create();
        $buku = Buku::factory()->create(['stok' => 10]);
        $id = $this->postJson('/api/transaksi/create', $this->payload($pelanggan, [
            ['id_buku' => $buku->id_buku, 'jumlah' => 4],
        ]))->json('data.id_transaksi');

        $this->putJson("/api/transaksi/update-status/{$id}", [
            'status' => StatusTransaksi::Completed->value,
        ])->assertOk()
            ->assertJsonPath('data.status', StatusTransaksi::Completed->value);

        $this->assertDatabaseHas('transaksi', [
            'id_transaksi' => $id,
            'status' => StatusTransaksi::Completed->value,
        ]);
        $this->assertSame(6, $buku->fresh()->stok);
    }

    public function test_transaksi_pending_dapat_dibatalkan_dan_stok_dikembalikan(): void
    {
        $pelanggan = Pelanggan::factory()->create();
        $buku = Buku::factory()->create(['stok' => 10]);
        $id = $this->postJson('/api/transaksi/create', $this->payload($pelanggan, [
            ['id_buku' => $buku->id_buku, 'jumlah' => 4],
        ]))->json('data.id_transaksi');

        $this->putJson("/api/transaksi/update-status/{$id}", [
            'status' => StatusTransaksi::Cancelled->value,
        ])->assertOk()
            ->assertJsonPath('data.status', StatusTransaksi::Cancelled->value);

        $this->assertDatabaseHas('transaksi', [
            'id_transaksi' => $id,
            'status' => StatusTransaksi::Cancelled->value,
        ]);
        $this->assertSame(10, $buku->fresh()->stok);
    }

    public function test_status_transaksi_final_tidak_dapat_diubah_lagi(): void
    {
        $pelanggan = Pelanggan::factory()->create();
        $buku = Buku::factory()->create(['stok' => 10]);
        $id = $this->postJson('/api/transaksi/create', $this->payload($pelanggan, [
            ['id_buku' => $buku->id_buku, 'jumlah' => 4],
        ]))->json('data.id_transaksi');

        $this->putJson("/api/transaksi/update-status/{$id}", [
            'status' => StatusTransaksi::Cancelled->value,
        ])->assertOk();

        $this->putJson("/api/transaksi/update-status/{$id}", [
            'status' => StatusTransaksi::Completed->value,
        ])->assertUnprocessable()
            ->assertInvalid([
                'status' => 'Status transaksi yang sudah selesai atau dibatalkan tidak dapat diubah.',
            ]);

        $this->assertSame(10, $buku->fresh()->stok);
        $this->assertDatabaseHas('transaksi', [
            'id_transaksi' => $id,
            'status' => StatusTransaksi::Cancelled->value,
        ]);
    }

    public function test_menghapus_transaksi_yang_dibatalkan_tidak_mengembalikan_stok_dua_kali(): void
    {
        $pelanggan = Pelanggan::factory()->create();
        $buku = Buku::factory()->create(['stok' => 10]);
        $id = $this->postJson('/api/transaksi/create', $this->payload($pelanggan, [
            ['id_buku' => $buku->id_buku, 'jumlah' => 4],
        ]))->json('data.id_transaksi');

        $this->putJson("/api/transaksi/update-status/{$id}", [
            'status' => StatusTransaksi::Cancelled->value,
        ])->assertOk();
        $this->deleteJson("/api/transaksi/delete/{$id}")->assertOk();

        $this->assertSame(10, $buku->fresh()->stok);
    }

    public function test_status_transaksi_harus_selesai_atau_dibatalkan(): void
    {
        $pelanggan = Pelanggan::factory()->create();
        $buku = Buku::factory()->create(['stok' => 10]);
        $id = $this->postJson('/api/transaksi/create', $this->payload($pelanggan, [
            ['id_buku' => $buku->id_buku, 'jumlah' => 4],
        ]))->json('data.id_transaksi');

        $this->putJson("/api/transaksi/update-status/{$id}", [
            'status' => StatusTransaksi::Pending->value,
        ])->assertUnprocessable()
            ->assertInvalid([
                'status' => 'The selected status is invalid.',
            ]);

        $this->assertSame(6, $buku->fresh()->stok);
        $this->assertDatabaseHas('transaksi', [
            'id_transaksi' => $id,
            'status' => StatusTransaksi::Pending->value,
        ]);
    }

    private function payload(Pelanggan $pelanggan, array $items): array
    {
        return [
            'id_pelanggan' => $pelanggan->id_pelanggan,
            'tanggal_transaksi' => now()->toDateString(),
            'items' => $items,
        ];
    }

    public function test_transaksi_mengurangi_stok_dan_menghitung_total(): void
    {
        $pelanggan = Pelanggan::factory()->create();
        $a = Buku::factory()->create(['harga' => 50000, 'stok' => 10]);
        $b = Buku::factory()->create(['harga' => 30000, 'stok' => 10]);

        $this->postJson('/api/transaksi/create', $this->payload($pelanggan, [
            ['id_buku' => $a->id_buku, 'jumlah' => 3],
            ['id_buku' => $b->id_buku, 'jumlah' => 2],
        ]))
            ->assertStatus(201)
            ->assertJsonPath('data.total_harga', 210000);

        $this->assertEquals(7, $a->fresh()->stok);
        $this->assertEquals(8, $b->fresh()->stok);
    }

    public function test_stok_tidak_cukup_mengembalikan_422_dengan_pesan_validasi(): void
    {
        $pelanggan = Pelanggan::factory()->create();
        $buku = Buku::factory()->create([
            'judul' => 'Buku Tersedia',
            'stok' => 2,
        ]);

        $this->postJson('/api/transaksi/create', $this->payload($pelanggan, [
            ['id_buku' => $buku->id_buku, 'jumlah' => 5],
        ]))
            ->assertUnprocessable()
            ->assertInvalid([
                'items' => 'Stok buku "Buku Tersedia" tidak cukup (sisa 2)',
            ]);

        $this->assertEquals(2, $buku->fresh()->stok);
        $this->assertDatabaseCount('transaksi', 0);
    }

    public function test_stock_exception_keeps_book_and_quantity_context(): void
    {
        $book = (new Buku)->forceFill([
            'id_buku' => 17,
            'judul' => 'Buku Tersedia',
            'stok' => 2,
        ]);

        $exception = StokTidakCukupException::forBook($book, 5);

        $this->assertSame(17, $exception->bukuId);
        $this->assertSame(5, $exception->jumlahDiminta);
        $this->assertSame(2, $exception->stokTersedia);
        $this->assertSame([
            'items' => ['Stok buku "Buku Tersedia" tidak cukup (sisa 2)'],
        ], $exception->errors());
    }

    public function test_item_buku_sama_digabung(): void
    {
        $pelanggan = Pelanggan::factory()->create();
        $buku = Buku::factory()->create(['harga' => 10000, 'stok' => 10]);

        $this->postJson('/api/transaksi/create', $this->payload($pelanggan, [
            ['id_buku' => $buku->id_buku, 'jumlah' => 2],
            ['id_buku' => $buku->id_buku, 'jumlah' => 3],
        ]))
            ->assertStatus(201)
            ->assertJsonPath('data.total_harga', 50000);

        $this->assertEquals(5, $buku->fresh()->stok);
    }

    public function test_hapus_transaksi_mengembalikan_stok(): void
    {
        $pelanggan = Pelanggan::factory()->create();
        $buku = Buku::factory()->create(['stok' => 10]);

        $id = $this->postJson('/api/transaksi/create', $this->payload($pelanggan, [
            ['id_buku' => $buku->id_buku, 'jumlah' => 4],
        ]))->json('data.id_transaksi');

        $this->assertEquals(6, $buku->fresh()->stok);

        $this->deleteJson("/api/transaksi/delete/{$id}")->assertOk();

        $this->assertEquals(10, $buku->fresh()->stok);
    }

    public function test_buku_yang_sudah_terjual_tidak_bisa_dihapus(): void
    {
        $pelanggan = Pelanggan::factory()->create();
        $buku = Buku::factory()->create(['stok' => 10]);

        $this->postJson('/api/transaksi/create', $this->payload($pelanggan, [
            ['id_buku' => $buku->id_buku, 'jumlah' => 1],
        ]))->assertStatus(201);

        $this->deleteJson("/api/buku/delete/{$buku->id_buku}")->assertStatus(422);
    }
}
