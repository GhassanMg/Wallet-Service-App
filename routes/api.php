<?php

use App\Http\Controllers\WalletController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Health Check
Route::get('/health', [HealthController::class, 'check']);

// Wallet Management Routes
Route::prefix('wallets')->group(function () {
    // List and create wallets
    Route::get('/', [WalletController::class, 'index']);
    Route::post('/', [WalletController::class, 'store']);
    
    // Get wallet details and balance
    Route::get('/{id}', [WalletController::class, 'show']);
    Route::get('/{id}/balance', [WalletController::class, 'balance']);
    
    // Get wallet transaction history
    Route::get('/{id}/transactions', [WalletController::class, 'transactions']);
    
    // Wallet operations (with idempotency middleware)
    Route::post('/{id}/deposit', [TransactionController::class, 'deposit'])
        ->middleware('idempotency');
    Route::post('/{id}/withdraw', [TransactionController::class, 'withdraw'])
        ->middleware('idempotency');
});

// Transfer Route (with idempotency middleware)
Route::post('/transfers', [TransactionController::class, 'transfer'])
    ->middleware('idempotency');
