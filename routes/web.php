<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GoogleDriveOauthController;
use App\Http\Controllers\RekapIkuController;
use App\Http\Controllers\Iku1Controller;
use App\Http\Controllers\AdminController;
use Illuminate\Support\Facades\Route;

// Redirect root to login
Route::get('/', function () {
    return redirect()->route('login');
})->name('home');

// Public route for Renstra Flipbook
Route::view('/renstra', 'renstra')->name('renstra.flipbook');



// Authenticated dashboard (with login)
Route::get('/user/dashboard', [DashboardController::class, 'dashboard'])
    ->middleware(['auth', 'verified'])
    ->name('user.dashboard');
Route::get('/dashboard', function() {
    return redirect()->route('user.dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

// Profile routes
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// User routes (CRUD for IKU data)
Route::middleware(['auth'])->prefix('user')->name('user.')->group(function () {

    Route::middleware('role:user')->group(function () {
        // IKU 1: Angka Efisiensi Edukasi
        Route::get('/iku1', [Iku1Controller::class, 'index'])->name('iku1.index');
        Route::get('/iku1/create', [Iku1Controller::class, 'create'])->name('iku1.create');
        Route::post('/iku1', [Iku1Controller::class, 'store'])->middleware('drive.connected')->name('iku1.store');
        Route::get('/iku1/{iku1}/edit', [Iku1Controller::class, 'edit'])->name('iku1.edit');
        Route::put('/iku1/{iku1}', [Iku1Controller::class, 'update'])->middleware('drive.connected')->name('iku1.update');
        Route::delete('/iku1/{iku1}', [Iku1Controller::class, 'destroy'])->name('iku1.destroy');
        // IKU 1.1: Sub IKU 1.1
        Route::resource('iku1_sub1', \App\Http\Controllers\Iku1Sub1Controller::class)->middleware(['store' => 'drive.connected', 'update' => 'drive.connected']);

        // IKU 2: Lulusan Bekerja/Studi/Wirausaha
        Route::resource('iku2', \App\Http\Controllers\Iku2Controller::class)->middleware(['store' => 'drive.connected', 'update' => 'drive.connected']);

        // IKU 3: Mahasiswa Berkegiatan di Luar Prodi
        Route::resource('iku3', \App\Http\Controllers\Iku3Controller::class)->middleware(['store' => 'drive.connected', 'update' => 'drive.connected']);

        // IKU 4: Dosen Rekognisi Internasional
        Route::resource('iku4', \App\Http\Controllers\Iku4Controller::class)->middleware(['store' => 'drive.connected', 'update' => 'drive.connected']);

    });

    // IKU 5: Luaran Kerja Sama
    Route::middleware('role:user,TimKerjaSama')->group(function () {
        Route::resource('iku5', \App\Http\Controllers\Iku5Controller::class)->middleware(['store' => 'drive.connected', 'update' => 'drive.connected']);
    });

    Route::middleware('role:user')->group(function () {

        // IKU 6: Publikasi Scopus/WoS
        Route::resource('iku6', \App\Http\Controllers\Iku6Controller::class)->middleware(['store' => 'drive.connected', 'update' => 'drive.connected']);

        // IKU 7: Keterlibatan SDGs
        Route::resource('iku7', \App\Http\Controllers\Iku7Controller::class)->middleware(['store' => 'drive.connected', 'update' => 'drive.connected']);

        // IKU 8: SDM Penyusun Kebijakan
        Route::resource('iku8', \App\Http\Controllers\Iku8Controller::class)->middleware(['store' => 'drive.connected', 'update' => 'drive.connected']);

    });

    // IKU 9: Pendapatan Non-UKT
    Route::middleware('role:TimKeuangan')->group(function () {
        Route::resource('iku9', \App\Http\Controllers\Iku9Controller::class)->middleware(['store' => 'drive.connected', 'update' => 'drive.connected']);
    });

    Route::middleware('role:user')->group(function () {

        // IKU 10: Zona Integritas
        Route::resource('iku10', \App\Http\Controllers\Iku10Controller::class)->middleware(['store' => 'drive.connected', 'update' => 'drive.connected']);
    });

    Route::middleware('role:TimPerencanaan')->group(function () {
        // IKU 11: Tata Kelola
        Route::resource('iku11', \App\Http\Controllers\Iku11Controller::class)->middleware(['store' => 'drive.connected', 'update' => 'drive.connected']);

        // IKU 12: Kesejahteraan Dosen
        Route::resource('iku12', \App\Http\Controllers\Iku12Controller::class)->middleware(['store' => 'drive.connected', 'update' => 'drive.connected']);

        // IKU 13: Kesehatan Finansial
        Route::resource('iku13', \App\Http\Controllers\Iku13Controller::class)->middleware(['store' => 'drive.connected', 'update' => 'drive.connected']);
    });

    // Rekap IKU manual tidak punya pemilik, jadi hanya admin yang boleh mengubahnya
    Route::middleware('role:admin')->group(function () {
        Route::resource('iku', RekapIkuController::class)->except(['index', 'show']);
    });

    Route::middleware('role:user,TimKerjaSama,TimKeuangan,TimPerencanaan')->group(function () {
        // General IKU routes
        Route::get('/iku/filter', [RekapIkuController::class, 'filter'])->name('iku.filter');
        Route::resource('iku', RekapIkuController::class)->only(['index', 'show']);

        Route::get('/drive/connect', [GoogleDriveOauthController::class, 'redirectToGoogle'])->name('drive.connect');
        Route::post('/drive/disconnect', [GoogleDriveOauthController::class, 'disconnect'])->name('drive.disconnect');
    });
});

Route::middleware(['auth', 'role:user,TimKerjaSama,TimKeuangan,TimPerencanaan'])->group(function () {
    Route::get('/auth/google/callback', [GoogleDriveOauthController::class, 'handleCallback'])->name('user.drive.callback');
});

// Admin routes (view all activities)
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'index'])->name('dashboard');
    Route::get('/dashboard-eksekutif', [AdminController::class, 'dashboardEksekutif'])->name('dashboard-eksekutif');
    Route::get('/activities', [AdminController::class, 'activities'])->name('activities');

    Route::get('/rekap-universitas', [AdminController::class, 'rekapUniversitas'])->name('rekap-universitas');
    Route::get('/manajemen-target', [AdminController::class, 'manajemenTarget'])->name('manajemen-target');
    Route::get('/capaian-kinerja', [AdminController::class, 'capaianKinerja'])->name('capaian-kinerja');
    Route::get('/kelola-capaian', [AdminController::class, 'kelolaCapaian'])->name('kelola-capaian');
    Route::get('/verifikasi', [AdminController::class, 'verifikasi'])->name('verifikasi');
    Route::get('/pengelolaan-periode', [AdminController::class, 'pengelolaanPeriode'])->name('pengelolaan-periode');
    Route::post('/pengelolaan-periode', [AdminController::class, 'storePeriode'])->name('pengelolaan-periode.store');
    Route::get('/arsip-laporan', [AdminController::class, 'arsipLaporan'])->name('arsip-laporan');
    Route::get('/iku-academy', [AdminController::class, 'ikuAcademy'])->name('iku-academy');
    
    // System Logs Viewer
    Route::get('/system-logs', [\App\Http\Controllers\AdminLogController::class, 'index'])->name('logs.index');
    Route::post('/system-logs/clear', [\App\Http\Controllers\AdminLogController::class, 'clear'])->name('logs.clear');

    // User management
    Route::get('/users', [AdminController::class, 'users'])->name('users');
    Route::get('/users/create', [AdminController::class, 'createUser'])->name('users.create');
    Route::post('/users', [AdminController::class, 'storeUser'])->name('users.store');
    Route::get('/users/{user}/edit', [AdminController::class, 'editUser'])->name('users.edit');
    Route::put('/users/{user}', [AdminController::class, 'updateUser'])->name('users.update');
    Route::delete('/users/{user}', [AdminController::class, 'destroyUser'])->name('users.destroy');

    // Faculty detail
    Route::get('/fakultas/{kode}', [AdminController::class, 'fakultasDetail'])->name('fakultas');

    // Fakultas & Prodi Management
    Route::get('/fakultas-manage', [AdminController::class, 'fakultasManage'])->name('fakultas.manage');
    Route::post('/fakultas', [AdminController::class, 'storeFakultas'])->name('fakultas.store');
    Route::put('/fakultas/{fakultas}', [AdminController::class, 'updateFakultas'])->name('fakultas.update');
    Route::delete('/fakultas/{fakultas}', [AdminController::class, 'destroyFakultas'])->name('fakultas.destroy');
    Route::post('/prodi', [AdminController::class, 'storeProdi'])->name('prodi.store');
    Route::put('/prodi/{prodi}', [AdminController::class, 'updateProdi'])->name('prodi.update');
    Route::delete('/prodi/{prodi}', [AdminController::class, 'destroyProdi'])->name('prodi.destroy');

    // Export rekap
    Route::get('/export', [AdminController::class, 'exportRekap'])->name('export');
});

require __DIR__ . '/auth.php';
