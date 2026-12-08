<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PengajuanController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::get('/pengajuan', [PengajuanController::class, 'index'])->name('pengajuan.index');
    Route::get('/pengajuan/create', [PengajuanController::class, 'create'])->name('pengajuan.create');
    Route::post('/pengajuan', [PengajuanController::class, 'store'])->middleware('throttle:10,1')->name('pengajuan.store');
    Route::get('/pengajuan/{pengajuan}', [PengajuanController::class, 'show'])->name('pengajuan.show');
    Route::get('/pengajuan/{pengajuan}/dokumen/{dokumen}', [PengajuanController::class, 'download'])->name('pengajuan.dokumen.download');
    Route::post('/pengajuan/{pengajuan}/keputusan', [PengajuanController::class, 'review'])->middleware('throttle:20,1')->name('pengajuan.review');
    Route::post('/pengajuan/{pengajuan}/proses', [PengajuanController::class, 'process'])->middleware('throttle:20,1')->name('pengajuan.process');
    Route::post('/pengajuan/{pengajuan}/selesai', [PengajuanController::class, 'complete'])->middleware('throttle:10,1')->name('pengajuan.complete');
    Route::patch('/pengajuan/{pengajuan}/kirim-ulang', [PengajuanController::class, 'resubmit'])->middleware('throttle:10,1')->name('pengajuan.resubmit');
});

require __DIR__.'/settings.php';
