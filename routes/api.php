<?php

use App\Http\Controllers\Api\TicketController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'ability:tickets', 'throttle:api'])->group(function () {
    Route::post('tickets', [TicketController::class, 'store'])->name('api.tickets.store');
    Route::post('tickets/{ticket}/messages', [TicketController::class, 'reply'])->name('api.tickets.reply');
});
