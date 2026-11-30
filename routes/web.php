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
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
 * Route untuk halaman CSSMoRA E-Voting Portal.
 */

// Beranda – menggunakan BerandaController yang sudah ada
Route::get('/', BerandaController::class)->name('home');

Route::middleware('auth')->get('/dashboard', function (Request $request) {
    if ($request->user()?->isAdmin()) {
        return redirect()->route('admin.dashboard');
    }

    return redirect()->route('home');
})->name('dashboard');

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', fn () => redirect()->route('admin.dashboard'));
    Route::get('/dashboard', AdminDashboardController::class)->name('dashboard');

    Route::prefix('pemilih')->name('pemilih.')->group(function () {
        Route::get('/', [AdminPemilihController::class, 'index'])->name('index');
        Route::get('/export', [AdminPemilihController::class, 'export'])->name('export');
        Route::post('/', [AdminPemilihController::class, 'store'])->name('store');
        Route::put('/{id}', [AdminPemilihController::class, 'update'])->name('update');
        Route::delete('/{id}', [AdminPemilihController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('kandidat')->name('kandidat.')->group(function () {
        Route::get('/', [AdminKandidatController::class, 'index'])->name('index');
        Route::post('/', [AdminKandidatController::class, 'store'])->name('store');
        Route::put('/{id}', [AdminKandidatController::class, 'update'])->name('update');
        Route::delete('/{id}', [AdminKandidatController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('pengaturan')->name('pengaturan.')->group(function () {
        Route::get('/', [AdminPengaturanController::class, 'index'])->name('index');
        Route::put('/', [AdminPengaturanController::class, 'update'])->name('update');
        Route::post('/mulai', [AdminPengaturanController::class, 'mulai'])->name('mulai');
        Route::post('/tutup', [AdminPengaturanController::class, 'tutup'])->name('tutup');
    });

    Route::prefix('hasil')->name('hasil.')->group(function () {
        Route::get('/', [AdminHasilController::class, 'index'])->name('index');
        Route::get('/pratinjau', [AdminHasilController::class, 'pratinjau'])->name('pratinjau');
        Route::get('/ekspor/pdf', [AdminHasilController::class, 'eksporPdf'])->name('ekspor-pdf');
    });

    Route::prefix('pengumuman')->name('pengumuman.')->group(function () {
        Route::get('/', [AdminPengumumanController::class, 'index'])->name('index');
        Route::post('/', [AdminPengumumanController::class, 'store'])->name('store');

        // Didaftarkan sebelum '/{id}' agar tidak tertangkap sebagai ID.
        Route::put('/banner', [AdminPengumumanController::class, 'perbaruiBanner'])->name('banner');
        Route::put('/footer', [AdminPengumumanController::class, 'perbaruiFooter'])->name('footer');

        Route::put('/{id}', [AdminPengumumanController::class, 'update'])->whereNumber('id')->name('update');
        Route::delete('/{id}', [AdminPengumumanController::class, 'destroy'])->whereNumber('id')->name('destroy');
    });
});

// Daftar Kandidat
Route::get('/daftar-kandidat', DaftarKandidatController::class)->name('daftar-kandidat');

// Pilih Kandidat – wajib login agar suara terikat ke akun pemilih yang sah.
Route::middleware('auth')->prefix('pilih')->name('pilih.')->group(function () {
    Route::get('/', [PilihController::class, 'index'])->name('index');
    Route::post('/', [PilihController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('store');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
