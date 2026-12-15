<?php

use App\Http\Controllers\ContentDirectoryController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:public-content')->group(function (): void {
    Route::get('/content-directory', [ContentDirectoryController::class, 'show'])->name('api.content-directory.show');
});
