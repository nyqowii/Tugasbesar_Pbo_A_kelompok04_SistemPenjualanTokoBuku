<?php

namespace App\Http\Controllers;

use App\Services\BukuService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BukuController extends Controller
{
    public function __construct(private readonly BukuService $bukuService) {}

    public function index(Request $request): JsonResponse
    {
        $search = $request->filled('search')
            ? $request->string('search')->toString()
            : null;
        $categoryId = $request->filled('id_kategori')
            ? $request->integer('id_kategori')
            : null;

        return response()->json([
            'data' => $this->bukuService->all($search, $categoryId),
        ]);
    }

    public function show(int $id): JsonResponse
    {
        return response()->json([
            'data' => $this->bukuService->findById($id),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'isbn' => 'required|string|max:20|unique:buku,isbn',
            'judul' => 'required|string|max:255',
            'penulis' => 'required|string|max:255',
            'id_kategori' => 'required|exists:kategori,id_kategori',
            'harga' => 'required|integer|min:0',
            'stok' => 'required|integer|min:0',
        ]);

        $buku = $this->bukuService->create($data);

        return response()->json(['data' => $buku->load('kategori')], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $buku = $this->bukuService->findById($id);

        $data = $request->validate([
            'isbn' => 'sometimes|string|max:20|unique:buku,isbn,'.$id.',id_buku',
            'judul' => 'sometimes|string|max:255',
            'penulis' => 'sometimes|string|max:255',
            'id_kategori' => 'sometimes|exists:kategori,id_kategori',
            'harga' => 'sometimes|integer|min:0',
            'stok' => 'sometimes|integer|min:0',
        ]);

        $this->bukuService->update($buku, $data);

        return response()->json(['data' => $buku->load('kategori')]);
    }

    public function destroy(int $id): JsonResponse
    {
        $buku = $this->bukuService->findById($id);

        if ($buku->detailTransaksi()->exists()) {
            return response()->json([
                'message' => 'Buku sudah pernah terjual, tidak bisa dihapus',
            ], 422);
        }

        $this->bukuService->delete($buku);

        return response()->json(['message' => 'Buku berhasil dihapus']);
    }
}
