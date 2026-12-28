<?php

use App\Http\Controllers\Api\Admin\CaisseController;
use App\Http\Controllers\Api\Admin\CatalogController;
use App\Http\Controllers\Api\Admin\DashboardController;
use App\Http\Controllers\Api\Admin\TicketController as AdminTicketController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\VerifCatalogController;
use App\Http\Controllers\Api\VerifTicketController;
use App\Http\Controllers\Api\VerifUsineController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:10,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::post('/logout-all', [AuthController::class, 'logoutAll']);
    });
});

Route::middleware('auth:sanctum')->prefix('admin')->group(function () {
    Route::get('/dashboard', DashboardController::class)
        ->middleware('api.module:analytics,tickets.index,tickets.today,tickets.pending');

    Route::get('/catalog', CatalogController::class)
        ->middleware('api.module:tickets.index,tickets.today,tickets.search');

    Route::get('/tickets', [AdminTicketController::class, 'index'])
        ->middleware('api.module:tickets.index,tickets.today,tickets.pending,tickets.validated,tickets.verified,tickets.paid,tickets.search');
    Route::post('/tickets', [AdminTicketController::class, 'store'])
        ->middleware('api.module:tickets.index');
    Route::get('/tickets/{ticket}', [AdminTicketController::class, 'show'])
        ->middleware('api.module:tickets.index,tickets.today,tickets.pending,tickets.validated,tickets.verified,tickets.paid,tickets.search')
        ->whereNumber('ticket');
    Route::post('/tickets/{ticket}/validate', [AdminTicketController::class, 'validateTicket'])
        ->middleware('api.module:tickets.pending,tickets.index')
        ->whereNumber('ticket');

    Route::get('/caisse', CaisseController::class)
        ->middleware('api.module:caisse.solde');
});

Route::middleware(['verif.env', 'verif.api'])->prefix('verif')->group(function () {
    Route::get('/usines', [VerifUsineController::class, 'index']);
    Route::get('/mes_usines.php', [VerifUsineController::class, 'index']);
    Route::get('/agents', [VerifCatalogController::class, 'agents']);
    Route::get('/vehicules', [VerifCatalogController::class, 'vehicules']);

    Route::get('/tickets', [VerifTicketController::class, 'index']);
    Route::post('/tickets/{id_ticket}/verify', [VerifTicketController::class, 'markVerified'])
        ->whereNumber('id_ticket');
    Route::post('/tickets/{id_ticket}/reject', [VerifTicketController::class, 'markRejected'])
        ->whereNumber('id_ticket');
    Route::post('/tickets/{id_ticket}/conform', [VerifTicketController::class, 'markConforme'])
        ->whereNumber('id_ticket');
    Route::get('/mes_tickets.php', [VerifTicketController::class, 'index']);
});
