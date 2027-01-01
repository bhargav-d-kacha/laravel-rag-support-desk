<?php

use App\Http\Controllers\ConnectController;
use App\Http\Controllers\DemoController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Bound through the user's team, so another team's records are a 404 everywhere.
Route::bind('document', fn (string $id) => Auth::user()?->team->documents()->findOrFail($id) ?? abort(404));
Route::bind('ticket', fn (string $id) => Auth::user()?->team->tickets()->findOrFail($id) ?? abort(404));

Route::inertia('/', 'Welcome')->name('home');
Route::inertia('how-it-works', 'HowItWorks')->name('how-it-works');

Route::post('demo', [DemoController::class, 'store'])->middleware('throttle:demo')->name('demo.store');

Route::middleware('auth')->group(function () {
    Route::get('dashboard', [TicketController::class, 'index'])->name('dashboard');

    Route::post('tickets', [TicketController::class, 'store'])->middleware('throttle:questions')->name('tickets.store');
    Route::get('tickets/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
    Route::post('tickets/{ticket}/retry', [TicketController::class, 'retry'])->middleware('throttle:questions')->name('tickets.retry');
    Route::post('tickets/{ticket}/approve', [TicketController::class, 'approve'])->name('tickets.approve');

    Route::get('connect', [ConnectController::class, 'show'])->name('connect.show');
    Route::post('connect/tokens', [ConnectController::class, 'storeToken'])->name('connect.tokens.store');
    Route::delete('connect/tokens/{token}', [ConnectController::class, 'destroyToken'])->whereNumber('token')->name('connect.tokens.destroy');

    Route::get('documents', [DocumentController::class, 'index'])->name('documents.index');
    Route::post('documents', [DocumentController::class, 'store'])
        ->middleware('throttle:uploads')
        ->name('documents.store');

    // Scoped to the signed-in user's team, so another team's document is a 404.
    Route::get('documents/{document}', [DocumentController::class, 'show'])->name('documents.show');
    Route::delete('documents/{document}', [DocumentController::class, 'destroy'])->name('documents.destroy');
});

require __DIR__.'/settings.php';
