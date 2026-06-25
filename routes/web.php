<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/query-builder', function () {
    return view('query-builder');
})->middleware(['auth']);


Route::get('/test', function () {
    return response()->json([request()->user()]);
})->middleware(['auth']);


Auth::routes();

Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->name('home');
