<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use Illuminate\Http\Request;

class KategoriController extends Controller
{
    public function index(Request $request)
    {
        $query = Kategori::withCount('buku');

        if ($request->filled('search')) {
            $query->where('nama_kategori', 'like', '%'.$request->search.'%');
        }

        return response()->json(['data' => $query->get()]);
    }

    public function show($id)
    {
        return response()->json(['data' => Kategori::with('buku')->findOrFail($id)]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_kategori' => 'required|string|max:100|unique:kategori,nama_kategori',
        ]);

        return response()->json(['data' => Kategori::create($data)], 201);
    }

    public function update(Request $request, $id)
    {
        $kategori = Kategori::findOrFail($id);

        $data = $request->validate([
            'nama_kategori' => 'required|string|max:100|unique:kategori,nama_kategori,'.$id.',id_kategori',
        ]);

        $kategori->update($data);

        return response()->json(['data' => $kategori]);
    }

    public function destroy($id)
    {
        $kategori = Kategori::withCount('buku')->findOrFail($id);

        if ($kategori->buku_count > 0) {
            return response()->json([
                'message' => 'Kategori masih dipakai oleh '.$kategori->buku_count.' buku, tidak bisa dihapus',
            ], 422);
        }

        $kategori->delete();

        return response()->json(['message' => 'Kategori berhasil dihapus']);
    }
}
