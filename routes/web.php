<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\KatalogController;
use App\Http\Controllers\PeminjamanController;
use App\Http\Controllers\ProfilController;
use Illuminate\Support\Facades\Route;

// Halaman pengunjung (tanpa login)
Route::get('/', [KatalogController::class, 'index'])->name('katalog.index');
Route::get('/buku/{buku}', [KatalogController::class, 'show'])->name('katalog.show');

// Otentikasi
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'formMasuk'])->name('login');
    Route::post('/masuk', [AuthController::class, 'masuk'])->middleware('throttle:6,1');
    Route::get('/daftar', [AuthController::class, 'formDaftar'])->name('daftar');
    Route::post('/daftar', [AuthController::class, 'daftar']);
});

Route::middleware('auth')->group(function () {
    Route::post('/keluar', [AuthController::class, 'keluar'])->name('keluar');
    Route::get('/profil', [ProfilController::class, 'edit'])->name('profil.edit');
    Route::put('/profil', [ProfilController::class, 'update'])->name('profil.update');

    // Peminjam
    Route::middleware('role:peminjam')->group(function () {
        Route::get('/pinjaman', [PeminjamanController::class, 'index'])->name('pinjaman.index');
        Route::get('/pinjaman/baru', [PeminjamanController::class, 'create'])->name('pinjaman.create');
        Route::post('/pinjaman', [PeminjamanController::class, 'store'])->name('pinjaman.store');
    });

    // Dibuka untuk peminjam (miliknya sendiri) dan admin; dibatasi oleh PeminjamanPolicy.
    Route::patch('/pinjaman/{peminjaman}/kembalikan', [PeminjamanController::class, 'kembalikan'])
        ->name('pinjaman.kembalikan');

    // Admin
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', Admin\DashboardController::class)->name('dashboard');
        Route::resource('buku', Admin\BukuController::class)->except('show')
            ->parameters(['buku' => 'buku']);
        Route::get('/peminjaman', [Admin\PeminjamanController::class, 'index'])->name('peminjaman.index');
        Route::patch('/peminjaman/{peminjaman}/lunas', [Admin\PeminjamanController::class, 'lunasi'])->name('peminjaman.lunasi');
        Route::get('/anggota', [Admin\AnggotaController::class, 'index'])->name('anggota.index');
        Route::get('/anggota/{id}/riwayat', [Admin\AnggotaController::class, 'riwayat'])->name('anggota.riwayat');
    });
});
