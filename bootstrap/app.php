<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Exceptions\WalletExceptions\InsufficientBalanceException;
use App\Exceptions\WalletExceptions\InvalidCurrencyException;
use App\Exceptions\WalletExceptions\SelfTransferException;
use App\Exceptions\WalletExceptions\DuplicateIdempotencyKeyException;
use App\Exceptions\WalletExceptions\WalletNotFoundException;
use App\Exceptions\WalletExceptions\InvalidAmountException;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Register idempotency middleware alias
        $middleware->alias([
            'idempotency' => \App\Http\Middleware\IdempotencyMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Handle custom wallet exceptions
        $exceptions->render(function (InsufficientBalanceException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'status' => false,
                'data' => null,
                'errors' => [$e->getMessage()],
                'status_code' => $e->getCode()
            ], $e->getCode());
        });

        $exceptions->render(function (InvalidCurrencyException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'status' => false,
                'data' => null,
                'errors' => [$e->getMessage()],
                'status_code' => $e->getCode()
            ], $e->getCode());
        });

        $exceptions->render(function (SelfTransferException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'status' => false,
                'data' => null,
                'errors' => [$e->getMessage()],
                'status_code' => $e->getCode()
            ], $e->getCode());
        });

        $exceptions->render(function (DuplicateIdempotencyKeyException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'status' => false,
                'data' => null,
                'errors' => [$e->getMessage()],
                'status_code' => $e->getCode()
            ], $e->getCode());
        });

        $exceptions->render(function (WalletNotFoundException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'status' => false,
                'data' => null,
                'errors' => [$e->getMessage()],
                'status_code' => $e->getCode()
            ], $e->getCode());
        });

        $exceptions->render(function (InvalidAmountException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'status' => false,
                'data' => null,
                'errors' => [$e->getMessage()],
                'status_code' => $e->getCode()
            ], $e->getCode());
        });
    })->create();
