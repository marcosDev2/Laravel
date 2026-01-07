<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Pessoa\BandeiraController;

Route::prefix('pessoas')->name('pessoas.')->group(function () {

    Route::prefix('bandeiras')->name('bandeiras.')->group(function () {
        Route::post('/', [BandeiraController::class, 'cadastro'])->name('store');
        Route::get('/', [BandeiraController::class, 'consulta'])->name('index');
    });

    Route::prefix('posto')->name('bandeiras.')->group(function () {
        Route::post('/', [BandeiraController::class, ''])->name('store');
        Route::get('/', [BandeiraController::class, ''])->name('index');
    });
});
