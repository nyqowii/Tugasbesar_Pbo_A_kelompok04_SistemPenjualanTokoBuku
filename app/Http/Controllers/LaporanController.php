<?php

namespace App\Http\Controllers;

use App\Models\Buku;
use App\Models\DetailTransaksi;
use App\Models\Pelanggan;
use App\Models\Transaksi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LaporanController extends Controller
{
    public function ringkasan(Request $request)
    {
        $transaksi = Transaksi::query();

        if ($request->filled('dari')) {
            $transaksi->where('tanggal_transaksi', '>=', $request->dari);
        }
        if ($request->filled('sampai')) {
            $transaksi->where('tanggal_transaksi', '<=', $request->sampai);
        }

        return response()->json([
            'total_pendapatan' => (int) $transaksi->sum('total_harga'),
            'jumlah_transaksi' => $transaksi->count(),
            'jumlah_judul' => Buku::count(),
            'total_stok' => (int) Buku::sum('stok'),
            'jumlah_pelanggan' => Pelanggan::count(),
        ]);
    }

    public function bukuTerlaris()
    {
        $data = DetailTransaksi::select(
            'id_buku',
            DB::raw('SUM(jumlah) as total_terjual'),
            DB::raw('SUM(subtotal) as total_pendapatan')
        )
            ->groupBy('id_buku')
            ->orderByDesc('total_terjual')
            ->with('buku:id_buku,judul,penulis')
            ->limit(5)
            ->get();

        return response()->json(['data' => $data]);
    }

    public function stokMenipis(Request $request)
    {
        $batas = (int) $request->query('batas', 5);

        $data = Buku::with('kategori')
            ->where('stok', '<=', $batas)
            ->orderBy('stok')
            ->get();

        return response()->json(['batas' => $batas, 'data' => $data]);
    }
}
