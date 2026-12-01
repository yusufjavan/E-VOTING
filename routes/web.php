<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\HasilController as AdminHasilController;
use App\Http\Controllers\Admin\KandidatController as AdminKandidatController;
use App\Http\Controllers\Admin\PemilihController as AdminPemilihController;
use App\Http\Controllers\Admin\PengaturanController as AdminPengaturanController;
use App\Http\Controllers\Admin\PengumumanController as AdminPengumumanController;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\DaftarKandidatController;
use App\Http\Controllers\PilihController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

/*
 * Route untuk halaman CSSMoRA E-Voting Portal.
 */

// Beranda – menggunakan BerandaController yang sudah ada
Route::get('/', BerandaController::class)->name('home');

Route::middleware('auth')->get('/dashboard', function () {
    return auth()->user()?->isAdmin()
        ? redirect()->route('admin.dashboard')
        : redirect()->route('home');
})->name('dashboard');

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', AdminDashboardController::class)->name('dashboard');

    Route::get('/pemilih', [AdminPemilihController::class, 'index'])->name('pemilih.index');
    Route::post('/pemilih', [AdminPemilihController::class, 'store'])->name('pemilih.store');
    Route::get('/pemilih/export', [AdminPemilihController::class, 'export'])->name('pemilih.export');
    Route::put('/pemilih/{id}', [AdminPemilihController::class, 'update'])->name('pemilih.update');
    Route::delete('/pemilih/{id}', [AdminPemilihController::class, 'destroy'])->name('pemilih.destroy');

    Route::get('/kandidat', [AdminKandidatController::class, 'index'])->name('kandidat.index');
    Route::post('/kandidat', [AdminKandidatController::class, 'store'])->name('kandidat.store');
    Route::put('/kandidat/{id}', [AdminKandidatController::class, 'update'])->name('kandidat.update');
    Route::delete('/kandidat/{id}', [AdminKandidatController::class, 'destroy'])->name('kandidat.destroy');

    Route::get('/hasil', [AdminHasilController::class, 'index'])->name('hasil.index');
    Route::get('/hasil/pratinjau', [AdminHasilController::class, 'pratinjau'])->name('hasil.pratinjau');
    Route::get('/hasil/ekspor-pdf', [AdminHasilController::class, 'eksporPdf'])->name('hasil.ekspor-pdf');

    Route::get('/pengaturan', [AdminPengaturanController::class, 'index'])->name('pengaturan.index');
    Route::put('/pengaturan', [AdminPengaturanController::class, 'update'])->name('pengaturan.update');
    Route::post('/pengaturan/mulai', [AdminPengaturanController::class, 'mulai'])->name('pengaturan.mulai');
    Route::post('/pengaturan/tutup', [AdminPengaturanController::class, 'tutup'])->name('pengaturan.tutup');
    Route::post('/pengaturan/reset', [AdminPengaturanController::class, 'reset'])->name('pengaturan.reset');

    Route::get('/pengumuman', [AdminPengumumanController::class, 'index'])->name('pengumuman.index');
    Route::post('/pengumuman', [AdminPengumumanController::class, 'store'])->name('pengumuman.store');
    Route::put('/pengumuman/banner', [AdminPengumumanController::class, 'banner'])->name('pengumuman.banner');
    Route::put('/pengumuman/footer', [AdminPengumumanController::class, 'footer'])->name('pengumuman.footer');
    Route::put('/pengumuman/{id}', [AdminPengumumanController::class, 'update'])->name('pengumuman.update');
    Route::delete('/pengumuman/{id}', [AdminPengumumanController::class, 'destroy'])->name('pengumuman.destroy');
});

// Daftar Kandidat
Route::get('/daftar-kandidat', DaftarKandidatController::class)->name('daftar-kandidat');

// Pilih Kandidat
Route::middleware('auth')->prefix('pilih')->name('pilih.')->group(function () {
    Route::get('/', [PilihController::class, 'index'])->name('index');
    Route::post('/', [PilihController::class, 'store'])->name('store');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
