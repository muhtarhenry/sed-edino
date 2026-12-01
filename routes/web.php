<?php

use App\Http\Controllers\AcuanController;
use App\Http\Controllers\AnggaranController;
use App\Http\Controllers\AwpSedController;
use App\Http\Controllers\AwpSnapshotController;
use App\Http\Controllers\MasukanController;
use App\Http\Controllers\MasukController;
use App\Http\Controllers\PenggunaController;
use App\Http\Controllers\SusunController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [MasukController::class, 'tampil'])->name('login');
    Route::get('/masuk/google', [MasukController::class, 'keGoogle'])->name('masuk.google');
    Route::get('/masuk/google/kembali', [MasukController::class, 'dariGoogle'])->middleware('throttle:20,1');
    Route::post('/masuk/lokal', [MasukController::class, 'lokal'])->name('masuk.lokal');
});

Route::middleware(['auth', 'aktif'])->group(function () {
    Route::post('/keluar', [MasukController::class, 'keluar'])->name('keluar');
    Route::redirect('/', '/susun');

    Route::get('/susun', [SusunController::class, 'index'])->name('susun');
    Route::get('/susun/tema/{tema}', [SusunController::class, 'muat']);
    Route::post('/susun/tema/{tema}', [SusunController::class, 'simpan'])->middleware('throttle:120,1');

    Route::get('/awp', [AwpSedController::class, 'index'])->name('awp');
    Route::get('/awp/csv', [AwpSedController::class, 'csv'])->name('awp.csv');

    Route::get('/anggaran/forecast', [AnggaranController::class, 'forecastIndex'])->name('anggaran.forecast.index');
    Route::get('/anggaran/forecast/{line}', [AnggaranController::class, 'forecast'])->name('anggaran.forecast');
    Route::post('/anggaran/forecast/{line}', [AnggaranController::class, 'forecastSimpan'])->name('anggaran.forecast.simpan');

    Route::post('/masukan', [MasukanController::class, 'kirim'])->name('masukan.kirim')->middleware('throttle:30,1');

    Route::middleware('can:kelola')->group(function () {
        Route::get('/pengguna', [PenggunaController::class, 'index'])->name('pengguna');
        Route::post('/pengguna', [PenggunaController::class, 'store'])->name('pengguna.store');
        Route::put('/pengguna/{pengguna}', [PenggunaController::class, 'update'])->name('pengguna.update');

        Route::get('/masukan', [MasukanController::class, 'index'])->name('masukan');
        Route::get('/masukan/ekspor', [MasukanController::class, 'ekspor'])->name('masukan.ekspor');
        Route::put('/masukan/{masukan}', [MasukanController::class, 'status'])->name('masukan.status');

        Route::get('/awp/snapshot', [AwpSnapshotController::class, 'index'])->name('awp.snapshot');
        Route::post('/awp/snapshot', [AwpSnapshotController::class, 'simpan'])->name('awp.snapshot.simpan');
        Route::get('/awp/snapshot/banding', [AwpSnapshotController::class, 'banding'])->name('awp.snapshot.banding');
        Route::get('/awp/snapshot/{snapshot}', [AwpSnapshotController::class, 'tampil'])->name('awp.snapshot.tampil');

        Route::get('/anggaran', [AnggaranController::class, 'index'])->name('anggaran');
        Route::get('/anggaran/pengaturan', [AnggaranController::class, 'pengaturan'])->name('anggaran.pengaturan');
        Route::post('/anggaran/kurs', [AnggaranController::class, 'kursSimpan'])->name('anggaran.kurs');
        Route::post('/anggaran/budget-line', [AnggaranController::class, 'budgetLineSimpan'])->name('anggaran.line.baru');
        Route::put('/anggaran/budget-line/{line}', [AnggaranController::class, 'budgetLineSimpan'])->name('anggaran.line');
        Route::put('/anggaran/pagu-unit', [AnggaranController::class, 'paguUnit'])->name('anggaran.pagu.unit');
        Route::get('/anggaran/aktual', [AnggaranController::class, 'aktual'])->name('anggaran.aktual');
        Route::put('/anggaran/aktual', [AnggaranController::class, 'aktualSimpan'])->name('anggaran.aktual.simpan');
        Route::post('/anggaran/aktual/unggah', [AnggaranController::class, 'aktualUnggah'])->name('anggaran.aktual.unggah');
        Route::post('/anggaran/aktual/batal', [AnggaranController::class, 'aktualBatal'])->name('anggaran.aktual.batal');

        Route::get('/acuan', [AcuanController::class, 'index'])->name('acuan');
        Route::post('/acuan/fy', [AcuanController::class, 'fyBaru'])->name('acuan.fy.baru');
        Route::put('/acuan/fy/{fy}/aktif', [AcuanController::class, 'fyAktifkan'])->name('acuan.fy.aktif');
        Route::put('/acuan/strategi/{strategi}', [AcuanController::class, 'strategi'])->name('acuan.strategi');
        Route::post('/acuan/strategi', [AcuanController::class, 'strategiBaru'])->name('acuan.strategi.baru');
        Route::put('/acuan/level/{level}', [AcuanController::class, 'level'])->name('acuan.level');
        Route::put('/acuan/eopo/{eopo}', [AcuanController::class, 'eopo'])->name('acuan.eopo');
        Route::post('/acuan/eopo', [AcuanController::class, 'eopoBaru'])->name('acuan.eopo.baru');
        Route::put('/acuan/mitra/{mitra}', [AcuanController::class, 'mitra'])->name('acuan.mitra');
        Route::post('/acuan/mitra', [AcuanController::class, 'mitraBaru'])->name('acuan.mitra.baru');
        Route::delete('/acuan/mitra/{mitra}', [AcuanController::class, 'mitraHapus'])->name('acuan.mitra.hapus');
        Route::put('/acuan/kategori/{kategori}', [AcuanController::class, 'kategori'])->name('acuan.kategori');
        Route::put('/acuan/pemetaan/{tema}', [AcuanController::class, 'pemetaan'])->name('acuan.pemetaan');
        Route::put('/acuan/tema/{tema}', [AcuanController::class, 'tema'])->name('acuan.tema');
        Route::put('/acuan/kelompok/{kelompok}', [AcuanController::class, 'kelompok'])->name('acuan.kelompok');
        Route::post('/acuan/kelompok', [AcuanController::class, 'kelompokBaru'])->name('acuan.kelompok.baru');
        Route::put('/acuan/marker/{marker}', [AcuanController::class, 'marker'])->name('acuan.marker');
        Route::post('/acuan/kelompok/{kelompok}/marker', [AcuanController::class, 'markerBaru'])->name('acuan.marker.baru');
    });
});
