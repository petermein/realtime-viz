<?php

use App\Http\Controllers\Api\StreamDataController;
use App\Http\Controllers\Api\StreamIngestController;
use Illuminate\Support\Facades\Route;

Route::prefix('')->group(function () {
    // Data ingestion endpoint (requires API token)
    Route::middleware(['auth.api'])->group(function () {
        Route::post('streams/{stream}/ingest', [StreamIngestController::class, 'ingest']);
    });

    // Data retrieval endpoints (public for public streams)
    Route::get('streams/{stream}/events', [StreamDataController::class, 'events']);
    Route::get('streams/{stream}/stats', [StreamDataController::class, 'stats']);
    Route::get('streams/{stream}/config', [StreamDataController::class, 'config']);
});

