<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\SpotController;

Route::get('/', function () {
    return view('home');
});

Auth::routes();

Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->name('home');

// Categories
Route::resource('category', CategoryController::class);
Route::get('/data-categories', [CategoryController::class, 'getCategories'])->name('data-categories');

// Spots
Route::resource('spot', SpotController::class);
Route::get('data-spots', [SpotController::class, 'getSpots'])->name('data-spots');
Route::get('spots.geojson', [SpotController::class, 'geojson'])->name('spots.geojson');
