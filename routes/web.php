<?php

use App\Http\Controllers\DocumentController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Bound through the user's team, so another team's records are a 404 everywhere, including the API.
Route::bind('document', fn (string $id) => Auth::user()?->team->documents()->findOrFail($id) ?? abort(404));
Route::bind('ticket', fn (string $id) => Auth::user()?->team->tickets()->findOrFail($id) ?? abort(404));

Route::inertia('/', 'Welcome')->name('home');

Route::get('join/{team}', [TeamController::class, 'join'])->middleware(['guest', 'signed'])->name('team.join');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [TicketController::class, 'index'])->name('dashboard');

    Route::get('tickets/create', [TicketController::class, 'create'])->name('tickets.create');
    Route::post('tickets', [TicketController::class, 'store'])->middleware('throttle:questions')->name('tickets.store');
    Route::get('tickets/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
    Route::post('tickets/{ticket}/claim', [TicketController::class, 'claim'])->name('tickets.claim');
    Route::delete('tickets/{ticket}/claim', [TicketController::class, 'release'])->name('tickets.release');
    Route::post('tickets/{ticket}/reply', [TicketController::class, 'reply'])->name('tickets.reply');

    Route::get('team', [TeamController::class, 'show'])->name('team.show');
    Route::post('team/tokens', [TeamController::class, 'storeToken'])->name('team.tokens.store');
    Route::delete('team/tokens/{token}', [TeamController::class, 'destroyToken'])->whereNumber('token')->name('team.tokens.destroy');

    Route::get('documents', [DocumentController::class, 'index'])->name('documents.index');
    Route::post('documents', [DocumentController::class, 'store'])
        ->middleware('throttle:uploads')
        ->name('documents.store');

    // Scoped to the signed-in user's team, so another team's document is a 404.
    Route::get('documents/{document}', [DocumentController::class, 'show'])->name('documents.show');
    Route::delete('documents/{document}', [DocumentController::class, 'destroy'])->name('documents.destroy');

    Route::post('documents/{document}/questions', [QuestionController::class, 'store'])
        ->middleware('throttle:questions')
        ->name('documents.questions.store');
});

require __DIR__.'/settings.php';
