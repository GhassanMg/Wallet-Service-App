<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IdempotencyMiddleware
{
    /**
     * Handle an incoming request.
     *
     *
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'])) {
            return $next($request);
        }

        $idempotencyKey = $request->header('Idempotency-Key');

        if (!$idempotencyKey || empty(trim($idempotencyKey))) {
            return response()->json([
                'message' => 'Idempotency-Key header is required for this operation.',
                'status' => false,
                'data' => null,
                'errors' => ['Idempotency-Key header is required.'],
                'status_code' => 400
            ], 400);
        }

        // idempotency key format should be UUID or similar
        if (strlen($idempotencyKey) < 10 || strlen($idempotencyKey) > 255) {
            return response()->json([
                'message' => 'Invalid Idempotency-Key format.',
                'status' => false,
                'data' => null,
                'errors' => ['Idempotency-Key must be between 10 and 255 characters.'],
                'status_code' => 400
            ], 400);
        }

        $request->merge(['idempotency_key' => $idempotencyKey]);

        return $next($request);
    }
}
