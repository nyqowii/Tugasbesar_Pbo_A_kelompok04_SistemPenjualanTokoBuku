<?php

namespace App\Http\Controllers;

use App\Models\Pelanggan;
use Illuminate\Http\Request;

class PelangganController extends Controller
{
    public function index(Request $request)
    {
        $query = Pelanggan::query();

        if ($request->filled('search')) {
            $cari = '%'.$request->search.'%';
            $query->where('nama_pelanggan', 'like', $cari)
                ->orWhere('email', 'like', $cari);
        }

        return response()->json(['data' => $query->get()]);
    }

    public function show($id)
    {
        return response()->json(['data' => Pelanggan::with('transaksi')->findOrFail($id)]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_pelanggan' => 'required|string|max:255',
            'email' => 'required|email|unique:pelanggan,email',
            'no_hp' => 'nullable|string|max:20',
            'alamat' => 'nullable|string|max:255',
        ]);

        return response()->json(['data' => Pelanggan::create($data)], 201);
    }

    public function update(Request $request, $id)
    {
        $pelanggan = Pelanggan::findOrFail($id);

        $data = $request->validate([
            'nama_pelanggan' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|unique:pelanggan,email,'.$id.',id_pelanggan',
            'no_hp' => 'nullable|string|max:20',
            'alamat' => 'nullable|string|max:255',
        ]);

        $pelanggan->update($data);

        return response()->json(['data' => $pelanggan]);
    }

    public function destroy($id)
    {
        $pelanggan = Pelanggan::findOrFail($id);

        if ($pelanggan->transaksi()->exists()) {
            return response()->json([
                'message' => 'Pelanggan punya riwayat transaksi, tidak bisa dihapus',
            ], 422);
        }

        $pelanggan->delete();

        return response()->json(['message' => 'Pelanggan berhasil dihapus']);
    }
}
