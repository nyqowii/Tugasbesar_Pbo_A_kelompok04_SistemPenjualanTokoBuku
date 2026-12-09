<?php

namespace App\Http\Controllers;

use App\Enums\StatusTransaksi;
use App\Exceptions\StokTidakCukupException;
use App\Models\Buku;
use App\Models\DetailTransaksi;
use App\Models\Transaksi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TransaksiController extends Controller
{
    public function index(Request $request)
    {
        $query = Transaksi::with('pelanggan');

        if ($request->filled('id_pelanggan')) {
            $query->where('id_pelanggan', $request->id_pelanggan);
        }
        if ($request->filled('dari')) {
            $query->where('tanggal_transaksi', '>=', $request->dari);
        }
        if ($request->filled('sampai')) {
            $query->where('tanggal_transaksi', '<=', $request->sampai);
        }

        return response()->json([
            'data' => $query->latest('tanggal_transaksi')->get(),
        ]);
    }

    public function show($id)
    {
        return response()->json([
            'data' => Transaksi::with(['pelanggan', 'detail.buku'])->findOrFail($id),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'id_pelanggan' => 'required|exists:pelanggan,id_pelanggan',
            'tanggal_transaksi' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.id_buku' => 'required|exists:buku,id_buku',
            'items.*.jumlah' => 'required|integer|min:1',
        ]);

        // Gabungkan item yang bukunya sama
        $items = collect($data['items'])
            ->groupBy('id_buku')
            ->map(fn ($grup) => $grup->sum('jumlah'));

        $transaksi = DB::transaction(function () use ($data, $items) {
            $transaksi = Transaksi::create([
                'id_pelanggan' => $data['id_pelanggan'],
                'tanggal_transaksi' => $data['tanggal_transaksi'],
                'total_harga' => 0,
            ]);

            $total = 0;

            foreach ($items as $idBuku => $jumlah) {
                $buku = Buku::lockForUpdate()->findOrFail($idBuku);

                if ($buku->stok < $jumlah) {
                    throw StokTidakCukupException::forBook($buku, (int) $jumlah);
                }

                $subtotal = $buku->harga * $jumlah;

                DetailTransaksi::create([
                    'id_transaksi' => $transaksi->id_transaksi,
                    'id_buku' => $buku->id_buku,
                    'jumlah' => $jumlah,
                    'harga_satuan' => $buku->harga,
                    'subtotal' => $subtotal,
                ]);

                $buku->decrement('stok', $jumlah);
                $total += $subtotal;
            }

            $transaksi->update(['total_harga' => $total]);

            return $transaksi;
        });

        return response()->json([
            'data' => $transaksi->load(['pelanggan', 'detail.buku']),
        ], 201);
    }

    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'status' => [
                'required',
                Rule::in([
                    StatusTransaksi::Completed->value,
                    StatusTransaksi::Cancelled->value,
                ]),
            ],
        ]);
        $status = StatusTransaksi::from($data['status']);

        $transaksi = DB::transaction(function () use ($id, $status): Transaksi {
            $transaksi = Transaksi::with('detail')->lockForUpdate()->findOrFail($id);

            if ($transaksi->status->isFinal()) {
                throw ValidationException::withMessages([
                    'status' => ['Status transaksi yang sudah selesai atau dibatalkan tidak dapat diubah.'],
                ]);
            }

            if ($status === StatusTransaksi::Cancelled) {
                foreach ($transaksi->detail as $item) {
                    Buku::where('id_buku', $item->id_buku)->increment('stok', $item->jumlah);
                }
            }

            $transaksi->update(['status' => $status]);

            return $transaksi;
        });

        return response()->json([
            'data' => $transaksi->load(['pelanggan', 'detail.buku']),
        ]);
    }

    public function destroy($id)
    {
        $transaksi = Transaksi::with('detail')->findOrFail($id);

        DB::transaction(function () use ($transaksi) {
            if ($transaksi->status !== StatusTransaksi::Cancelled) {
                foreach ($transaksi->detail as $item) {
                    Buku::where('id_buku', $item->id_buku)->increment('stok', $item->jumlah);
                }
            }

            $transaksi->delete();
        });

        return response()->json(['message' => 'Transaksi dihapus, stok dikembalikan']);
    }
}
