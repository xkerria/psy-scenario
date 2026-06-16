<?php

use App\Http\Controllers\DefaultLlmProviderController;
use App\Http\Controllers\LlmProviderController;
use App\Http\Controllers\Training\TrainingController;
use App\Http\Controllers\Training\TrainingSessionController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::get('training', [TrainingController::class, 'index'])->name('training.index');
Route::post('training/sessions', [TrainingSessionController::class, 'store'])
    ->middleware('throttle:20,1')
    ->name('training.sessions.store');
Route::get('training/sessions/{trainingSession}', [TrainingSessionController::class, 'show'])
    ->name('training.sessions.show');
Route::patch('training/sessions/{trainingSession}', [TrainingSessionController::class, 'update'])
    ->middleware('throttle:20,1')
    ->name('training.sessions.update');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');

    Route::get('llm-providers', [LlmProviderController::class, 'index'])->name('llm-providers.index');
    Route::post('llm-providers', [LlmProviderController::class, 'store'])
        ->name('llm-providers.store');
    Route::patch('llm-providers/{llmProvider}', [LlmProviderController::class, 'update'])
        ->name('llm-providers.update');
    Route::patch('llm-providers/{llmProvider}/default', DefaultLlmProviderController::class)
        ->name('llm-providers.default');
});

require __DIR__.'/settings.php';
