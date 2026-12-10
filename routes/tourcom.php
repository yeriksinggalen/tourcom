<?php

use App\Http\Controllers\TourComController as T;
use App\Http\Middleware\TourComTime;
use Illuminate\Support\Facades\Route;

Route::middleware(TourComTime::class)->controller(T::class)->group(function () {
    Route::get('/', 'home')->name('dashboard');
    Route::get('/beranda', 'landing');
    Route::get('/masuk', 'loginForm')->name('login');
    Route::post('/masuk', 'login')->middleware('throttle:30,1');
    Route::middleware('auth')->group(function () {
        Route::post('/keluar', 'logout');
        Route::get('/akun', 'account');
        Route::post('/akun', 'password')->middleware('throttle:8,1');
        Route::post('/workspace', 'switchSpace');
        Route::post('/workspace/baru', 'createSpace');
        Route::get('/modul/{module}', 'index');
        Route::get('/modul/{module}/baru', 'form');
        Route::post('/modul/{module}', 'store');
        Route::get('/modul/{module}/template', 'csvTemplate');
        Route::post('/modul/{module}/impor', 'import');
        Route::get('/modul/{module}/{id}', 'detail')->whereNumber('id');
        Route::get('/modul/{module}/{id}/ubah', 'form')->whereNumber('id');
        Route::put('/modul/{module}/{id}', 'store')->whereNumber('id');
        Route::delete('/modul/{module}/{id}', 'destroy')->whereNumber('id');
        Route::post('/konten/{id}/{step}', 'transition')->whereNumber('id')->whereIn('step', ['ajukan', 'terbit']);
        Route::post('/anggota/{id}/cabut', 'revoke')->whereNumber('id');
        Route::post('/anggota/{id}/reset-sandi', 'resetPassword')->whereNumber('id');
        Route::get('/laporan/{id}/csv', 'export')->whereNumber('id');
    });
});
