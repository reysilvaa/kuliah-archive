<?php

use App\Http\Controllers\AnggotaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\MSJBaseController;
use App\Http\Controllers\PageController;
/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

use App\Http\Controllers\PengajuanPinjamanController;
use App\Http\Controllers\PotonganController;
use App\Http\Controllers\ReportrekapController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/dashboard');
})->middleware('auth');
Route::get('/auth/{token}', [LoginController::class, 'auth'])->name('auth');
Route::get('/login', [LoginController::class, 'show'])->middleware('guest')->name('login');
Route::post('/login', [LoginController::class, 'login'])->middleware('guest')->name('login.perform');

Route::group(['middleware' => 'auth'], function () {
    Route::get('/profile', [PageController::class, 'profile'])->name('profile'); // view profile
    Route::post('/profile/update', [PageController::class, 'update'])->name('profile.update'); // update profle
    Route::get('/changepass', [PageController::class, 'changepass'])->name('changepass'); // view change password
    Route::post('/changepass/update', [PageController::class, 'changepass_update'])->name('changepass.update'); // update password
    Route::post('logout', [LoginController::class, 'logout'])->name('logout');

    // Specific routes must come before catch-all routes
    Route::get('/anggota/karyawan/{nik}', [AnggotaController::class, 'getKaryawanData'])->name('anggota.getKaryawan');

    Route::post('/pengajuanPinjaman/calculate', [PengajuanPinjamanController::class, 'calculate'])->name('pengajuan.calculate');
    Route::post('/pengajuanPinjaman/checkJenisPengajuan', [PengajuanPinjamanController::class, 'checkJenisPengajuan'])->name('pengajuan.checkJenis');

    // Report generation routes
    Route::post('/reportrekap/generate/{type}', [ReportrekapController::class, 'store'])->name('reportrekap.generate');

    // Dashboard chart API
    Route::get('/dashboard/chart-data', [DashboardController::class, 'getChartData'])->name('dashboard.chart-data');
    Route::get('/dashboard/laporan-keuangan', [DashboardController::class, 'getLaporanKeuangan'])->name('dashboard.laporan-keuangan');
    Route::get('/dashboard/pinjaman-departemen', [DashboardController::class, 'getPinjamanPerDepartemen'])->name('dashboard.pinjaman-departemen');

    Route::post('potongan/check-transfer-status', [PotonganController::class, 'checkTransferStatus'])->name('potongan.check-transfer-status');

    // Export data routes
    Route::get('export-data/{module}/{type}', [MSJBaseController::class, 'exportData'])->name('export.data');

    // Catch-all routes must be at the end
    Route::get('/{page}', [PageController::class, 'index'])->name(''); // route list
    Route::post('/{page}', [PageController::class, 'index'])->name(''); // route store
    Route::get('/{page}/{action}', [PageController::class, 'index'])->name(''); // route show, add, edit
    Route::put('/{page}/{action}', [PageController::class, 'index'])->name(''); // route update
    Route::delete('/{page}/{action}', [PageController::class, 'index'])->name(''); // route delete(destroy)
    Route::get('/{page}/{action}/{id}', [PageController::class, 'index'])->name(''); // route CRUD
});
