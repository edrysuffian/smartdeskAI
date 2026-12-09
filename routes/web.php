<?php

use App\Http\Controllers\Agent\DraftReplyController;
use App\Http\Controllers\Agent\TicketController as AgentTicketController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicTicketController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicTicketController::class, 'create'])->name('home');

Route::post('/tickets', [PublicTicketController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('tickets.store');

Route::get('/tickets/{ticket}/submitted', [PublicTicketController::class, 'submitted'])
    ->name('tickets.submitted');

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [AgentTicketController::class, 'index'])->name('dashboard');

    Route::get('/agent/tickets', [AgentTicketController::class, 'index'])->name('agent.tickets.index');
    Route::get('/agent/tickets/{ticket}', [AgentTicketController::class, 'show'])->name('agent.tickets.show');
    Route::patch('/agent/tickets/{ticket}/classification', [AgentTicketController::class, 'updateClassification'])
        ->name('agent.tickets.classification');
    Route::patch('/agent/tickets/{ticket}/status', [AgentTicketController::class, 'updateStatus'])
        ->name('agent.tickets.status');
    Route::post('/agent/tickets/{ticket}/reply', [AgentTicketController::class, 'storeReply'])
        ->name('agent.tickets.reply');
    Route::post('/agent/tickets/{ticket}/retry', [AgentTicketController::class, 'retryClassification'])
        ->name('agent.tickets.retry');

    Route::post('/agent/tickets/{ticket}/draft', [DraftReplyController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('agent.tickets.draft');

    Route::get('/agent/tickets/{ticket}/draft/stream', [DraftReplyController::class, 'stream'])
        ->middleware('throttle:10,1')
        ->name('agent.tickets.draft.stream');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
