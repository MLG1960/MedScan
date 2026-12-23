<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\KatalogController;
use App\Http\Controllers\ImporController;
use App\Http\Controllers\DokterController;
use App\Http\Controllers\ResepController;
use App\Http\Controllers\PatientController;

Route::get('/', function () {
    if (session()->has('dokter_id')) {
        $user = \App\Models\Dokter::find(session('dokter_id'));
        if ($user) {
            return redirect()->route($user->halamanAwal());
        }
    }
    return redirect()->route('login');
});

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::get('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('medscan.auth')->group(function () {
    Route::match(['get', 'post'], '/profil', [ProfilController::class, 'index'])->name('profil');

    Route::middleware('medscan.auth:dokter,apoteker')->group(function () {
        Route::match(['get', 'post'], '/katalog-obat', [KatalogController::class, 'index'])->name('katalog-obat');
        Route::get('/riwayat-resep', [ResepController::class, 'history'])->name('riwayat-resep');
    });

    Route::middleware('medscan.auth:apoteker')->group(function () {
        Route::match(['get', 'post'], '/impor-obat', [ImporController::class, 'index'])->name('impor-obat');
        Route::match(['get', 'post'], '/edit-obat', [KatalogController::class, 'edit'])->name('edit-obat');
        Route::get('/riwayat-resep/ekspor', [ResepController::class, 'export'])->name('riwayat-resep.ekspor');
    });

    Route::middleware('medscan.auth:admin')->group(function () {
        Route::match(['get', 'post'], '/kelola-dokter', [DokterController::class, 'index'])->name('kelola-dokter');
        Route::match(['get', 'post'], '/edit-dokter', [DokterController::class, 'edit'])->name('edit-dokter');
    });

    Route::middleware('medscan.auth:dokter')->group(function () {
        Route::get('/buat-qr-resep', [ResepController::class, 'create'])->name('buat-qr-resep');
        Route::post('/simpan-resep', [ResepController::class, 'store'])->name('simpan-resep');
        Route::post('/simpan-resep.php', [ResepController::class, 'store']);
    });
});

Route::get('/lihat-resep', [PatientController::class, 'show'])->name('lihat-resep');
Route::get('/lihat-resep.php', [PatientController::class, 'show'])->name('lihat-resep.php');
