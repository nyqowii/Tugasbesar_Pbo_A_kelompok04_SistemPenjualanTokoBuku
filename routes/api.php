<?php

use App\Http\Controllers\BukuController;
use App\Http\Controllers\KategoriController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\PelangganController;
use App\Http\Controllers\TransaksiController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json([
    'nama' => config('app.name'),
    'versi' => '1.0',
    'modul' => ['kategori', 'buku', 'pelanggan', 'transaksi', 'laporan'],
]));

Route::post('/login', [LoginController::class, 'store'])
    ->middleware('throttle:login');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy']);

    Route::prefix('kategori')->group(function () {
        Route::get('/get', [KategoriController::class, 'index']);
        Route::get('/get/{id}', [KategoriController::class, 'show']);
        Route::post('/create', [KategoriController::class, 'store']);
        Route::put('/update/{id}', [KategoriController::class, 'update']);
        Route::delete('/delete/{id}', [KategoriController::class, 'destroy']);
    });

    Route::prefix('buku')->group(function () {
        Route::get('/get', [BukuController::class, 'index']);
        Route::get('/get/{id}', [BukuController::class, 'show']);
        Route::post('/create', [BukuController::class, 'store']);
        Route::put('/update/{id}', [BukuController::class, 'update']);
        Route::delete('/delete/{id}', [BukuController::class, 'destroy']);
    });

    Route::prefix('pelanggan')->group(function () {
        Route::get('/get', [PelangganController::class, 'index']);
        Route::get('/get/{id}', [PelangganController::class, 'show']);
        Route::post('/create', [PelangganController::class, 'store']);
        Route::put('/update/{id}', [PelangganController::class, 'update']);
        Route::delete('/delete/{id}', [PelangganController::class, 'destroy']);
    });

    Route::prefix('transaksi')->group(function () {
        Route::get('/get', [TransaksiController::class, 'index']);
        Route::get('/get/{id}', [TransaksiController::class, 'show']);
        Route::post('/create', [TransaksiController::class, 'store']);
        Route::put('/update-status/{id}', [TransaksiController::class, 'updateStatus']);
        Route::delete('/delete/{id}', [TransaksiController::class, 'destroy']);
    });

    Route::prefix('laporan')->group(function () {
        Route::get('/ringkasan', [LaporanController::class, 'ringkasan']);
        Route::get('/buku-terlaris', [LaporanController::class, 'bukuTerlaris']);
        Route::get('/stok-menipis', [LaporanController::class, 'stokMenipis']);
    });
});
