<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Home page with translation (public)
Route::get('/', [\App\Http\Controllers\TranslationController::class, 'index'])->name('home');
Route::post('translations', [\App\Http\Controllers\TranslationController::class, 'store'])->name('translations.store');
Route::get('tts/stream', [\App\Http\Controllers\TranslationController::class, 'streamTTS'])->name('tts.stream');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', function () {
        return Inertia::render('dashboard');
    })->name('dashboard');
});

require __DIR__.'/settings.php';
