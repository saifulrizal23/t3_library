<?php

use App\Http\Controllers\BookController;
use App\Http\Controllers\SyncLogController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/books');
Route::resource('books', BookController::class);
Route::resource('sync-logs', SyncLogController::class)->only(['index', 'store', 'show'])
    ->middlewareFor('store', 'throttle:10,1,sync');
