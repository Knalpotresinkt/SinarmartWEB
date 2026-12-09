<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PemasokPortalController;
use App\Http\Controllers\PengadaanController;
use App\Http\Controllers\PenggunaController;
use App\Http\Controllers\PenjualanController;
use App\Http\Controllers\ReturController;
use App\Http\Controllers\ShiftController;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Endpoint REST API untuk sinkronisasi transaksi dari aplikasi kasir offline/desktop
Route::post('/api/sync/transaksi', [PenjualanController::class, 'apiSync'])
    ->withoutMiddleware([ValidateCsrfToken::class])
    ->name('api.sync.transaksi');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Akses Pemilik & Admin Gudang
    Route::middleware('role:pemilik,admin_gudang')->group(function () {
        Route::get('/barang', [BarangController::class, 'index'])->name('barang.index');
        Route::post('/barang', [BarangController::class, 'store'])->name('barang.store');
        Route::post('/barang/{kode}/update', [BarangController::class, 'update'])->name('barang.update');
        Route::post('/barang/{kode}/opname', [BarangController::class, 'opname'])->name('barang.opname');
        Route::post('/barang/{kode}/toggle-status', [BarangController::class, 'toggleStatus'])->name('barang.toggle-status');
        Route::get('/barang/label-rak', [BarangController::class, 'labelRak'])->name('barang.label');

        Route::get('/pengadaan', [PengadaanController::class, 'index'])->name('pengadaan.index');
        Route::post('/pengadaan/pemasok', [PengadaanController::class, 'storePemasok'])->name('pengadaan.pemasok.store');
        Route::post('/pengadaan/pesanan', [PengadaanController::class, 'storePesanan'])->name('pengadaan.pesanan.store');
        Route::post('/pengadaan/terima', [PengadaanController::class, 'storePenerimaan'])->name('pengadaan.terima.store');
        Route::post('/pengadaan/{id}/lunasi', [PengadaanController::class, 'lunasi'])->name('pengadaan.lunasi');
    });

    // Akses Khusus Pemilik
    Route::middleware('role:pemilik')->group(function () {
        Route::post('/barang/{kode}/harga', [BarangController::class, 'updateHarga'])->name('barang.harga');
        Route::post('/pengadaan/{id}/verifikasi', [PengadaanController::class, 'verifikasi'])->name('pengadaan.verifikasi');
        Route::post('/retur/{id}/verifikasi', [ReturController::class, 'verifikasi'])->name('retur.verifikasi');
        Route::post('/riwayat-transaksi/{id}/duplikat', [PenjualanController::class, 'tandaiDuplikat'])->name('pos.duplikat');

        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/export-csv', [LaporanController::class, 'exportCsv'])->name('laporan.csv');

        Route::get('/pengguna', [PenggunaController::class, 'index'])->name('pengguna.index');
        Route::post('/pengguna', [PenggunaController::class, 'store'])->name('pengguna.store');
        Route::post('/pengguna/{id}/update', [PenggunaController::class, 'update'])->name('pengguna.update');
        Route::post('/pengguna/{id}/toggle', [PenggunaController::class, 'toggleStatus'])->name('pengguna.toggle');
    });

    // Akses Khusus Kasir
    Route::middleware('role:kasir')->group(function () {
        Route::get('/shift', [ShiftController::class, 'index'])->name('shift.index');
        Route::post('/shift/buka', [ShiftController::class, 'buka'])->name('shift.buka');
        Route::post('/shift/{id}/tutup', [ShiftController::class, 'tutup'])->name('shift.tutup');

        Route::get('/pos', [PenjualanController::class, 'index'])->name('pos.index');
        Route::post('/pos', [PenjualanController::class, 'store'])->name('pos.store');

        Route::get('/pos/sync', [PenjualanController::class, 'syncIndex'])->name('pos.sync.index');
        Route::post('/pos/sync/simulasi', [PenjualanController::class, 'simulasiPending'])->name('pos.sync.simulasi');
        Route::post('/pos/sync/{kunci}/kirim', [PenjualanController::class, 'kirimUlang'])->name('pos.sync.kirim');
    });

    // Akses Khusus Pemasok (Uji No. 29 - 31)
    Route::middleware('role:pemasok')->group(function () {
        Route::get('/portal-pemasok', [PemasokPortalController::class, 'index'])->name('pemasok.portal');
    });

    // Akses Bersama Kasir & Pemilik
    Route::middleware('role:kasir,pemilik')->group(function () {
        Route::get('/riwayat-transaksi', [PenjualanController::class, 'riwayat'])->name('pos.riwayat');
        Route::get('/pos/struk/{id}', [PenjualanController::class, 'struk'])->name('pos.struk');

        Route::get('/retur', [ReturController::class, 'index'])->name('retur.index');
        Route::post('/retur', [ReturController::class, 'store'])->name('retur.store');
    });
});