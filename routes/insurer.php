<?php

use App\Http\Controllers\InsurerAccountController;
use App\Http\Controllers\InsurerPortalController;
use App\Http\Middleware\InsurerSession;
use Illuminate\Support\Facades\Route;

Route::prefix('sigortaci')->name('insurer.')->controller(InsurerPortalController::class)->group(function () {
    Route::get('giris', 'login')->name('login');
    Route::post('giris', 'authenticate')->middleware('throttle:5,1')->name('authenticate');
    Route::post('cikis', 'logout')->name('logout');
    Route::middleware(InsurerSession::class)->group(function () {
        Route::get('/', 'index')->name('home');
        Route::get('arac/{vehicle}/belge/{document}', 'file')->whereNumber(['vehicle', 'document'])->name('file');
    });
});

Route::middleware('auth')->prefix('sigortaci-hesaplari')->name('insurer-accounts.')
    ->controller(InsurerAccountController::class)->group(function () {
        Route::get('yeni', 'form')->name('create');
        Route::post('/', 'save')->name('store');
        Route::get('{id}/duzenle', 'form')->whereNumber('id')->name('edit');
        Route::put('{id}', 'save')->whereNumber('id')->name('update');
        Route::delete('{id}', 'destroy')->whereNumber('id')->name('destroy');
    });
