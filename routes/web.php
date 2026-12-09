<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'nama' => config('app.name'),
        'versi' => '1.0',
        'modul' => ['kategori', 'buku', 'pelanggan', 'transaksi', 'laporan'],
    ]);
});
