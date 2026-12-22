<?php

use App\Http\Controllers\Api\BookController;
use App\Http\Controllers\Api\SyncLogController;
use Illuminate\Support\Facades\Route;

Route::name('api.')->middleware('throttle:60,1')->group(function () {
    Route::apiResource('books', BookController::class);
    Route::apiResource('sync-logs', SyncLogController::class)->only(['index', 'store', 'show'])
        ->middlewareFor('store', 'throttle:10,1,sync');
});
