<?php

use App\Http\Controllers\Auth\DangKyController;
use App\Http\Controllers\Auth\DangNhapController;
use Illuminate\Support\Facades\Route;

// Trang chủ
Route::get('/', function () {
    return view('trang-chu');
})->name('trang-chu');

// Xác thực tài khoản
Route::get('/dang-nhap', [DangNhapController::class, 'hienForm'])
    ->middleware('guest')
    ->name('dang-nhap');

Route::post('/dang-nhap', [DangNhapController::class, 'xuLy'])
    ->middleware('throttle:5,1')
    ->name('dang-nhap.xu-ly');

Route::get('/dang-ky', [DangKyController::class, 'hienForm'])
    ->middleware('guest')
    ->name('dang-ky');

Route::post('/dang-ky', [DangKyController::class, 'xuLy'])
    ->middleware('throttle:5,1')
    ->name('dang-ky.xu-ly');

Route::post('/dang-xuat', [DangNhapController::class, 'dangXuat'])
    ->middleware('auth')
    ->name('dang-xuat');

// Dashboard Quản trị
Route::get('/quan-tri', function () {
    return view('quan-tri.dashboard');
})->middleware(['auth', 'vai_tro:ADMIN,OWNER,STAFF'])->name('quan-tri.dashboard');
