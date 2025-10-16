<?php

use App\Models\Stream;
use Illuminate\Support\Facades\Route;
use Laravel\WorkOS\Http\Middleware\ValidateSessionWithWorkOS;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware([
    'auth',
    ValidateSessionWithWorkOS::class,
])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');

    // Stream management routes
    Route::get('streams', function () {
        return view('livewire.pages.streams.index');
    })->name('streams.index');

    Route::get('streams/{stream}', function (Stream $stream) {
        return view('livewire.pages.streams.show', compact('stream'));
    })->name('streams.show');
});

// Embed routes (public)
Route::get('embed/{stream}', function (Stream $stream) {
    return view('components.embed-visual', [
        'streamId' => $stream->slug,
        'visualType' => request('type', 'auto'),
    ]);
})->name('embed');

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
