<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Laravel\Fortify\Features;

Route::get('/', function () {
    return Inertia::render('welcome', [
        'canRegister' => Features::enabled(Features::registration()),
    ]);
})->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', function () {
        return Inertia::render('dashboard');
    })->name('dashboard');
});

Route::middleware(['auth'])->group(function () {
    Route::get('translations', [\App\Http\Controllers\TranslationController::class, 'index'])->name('translations.index');
    Route::post('translations', [\App\Http\Controllers\TranslationController::class, 'store'])->name('translations.store');
    Route::get('translations/{translation}', [\App\Http\Controllers\TranslationController::class, 'show'])->name('translations.show');
    Route::get('translations/{translation}/audio', [\App\Http\Controllers\TranslationController::class, 'audio'])->name('translations.audio');
});

require __DIR__.'/settings.php';
