<?php

use App\Http\Controllers\QueryBuilderController;
use App\Http\Controllers\ReportController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - Query Builder
|--------------------------------------------------------------------------
| این روت‌ها باید پشت middleware احراز هویت قرار بگیرند
| مثال: ->middleware(['auth:sanctum'])
*/



Route::middleware(['auth:sanctum'])->prefix('query-builder')->name('query-builder.')->group(function () {


    Route::prefix('reports')->name('report.')->group(function () {
        Route::get('/', [ReportController::class, 'list'])->name('list');
        Route::post('notify/{id}', [ReportController::class, 'notify'])->name('notify');
        Route::post('generate', [ReportController::class, 'generate'])->name('generate');
        Route::get('/{id}/download', [ReportController::class, 'download'])->name('download');
        Route::get('/{id}', [ReportController::class, 'show'])->name('show');
    });


    // دریافت سورس‌ها و متادیتا
    Route::get('sources', [QueryBuilderController::class, 'sources'])
        ->name('sources');

    // اجرای کوئری و دریافت نتیجه JSON
    Route::post('execute', [QueryBuilderController::class, 'execute'])
        ->name('execute');

    // اجرای کوئری و دانلود Excel
    Route::post('export', [QueryBuilderController::class, 'export'])
        ->name('export');

    // save the query
    Route::post('save', [QueryBuilderController::class, 'save'])
        ->name('save')
    ;

    // saved queries for the current user
    Route::get('saved', [QueryBuilderController::class, 'saved'])
        ->name('saved');

    Route::get('saved/search', [QueryBuilderController::class, 'searchSaved'])
        ->name('saved.search');

    Route::put('saved/{id}/title', [QueryBuilderController::class, 'updateTitle'])
        ->name('saved.update-title');

    Route::delete('saved/{id}', [QueryBuilderController::class, 'destroy'])
        ->name('saved.destroy');
});


Route::post('/broadcasting/auth', function (Request $request) {
    return Broadcast::auth($request);
});
