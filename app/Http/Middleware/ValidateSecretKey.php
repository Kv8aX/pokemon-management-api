<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Walidacja nagłowka X-SUPER-SECRET-KEY
 *
 * Klucz jest porównywany z wartością z config('services.pokemon.super_secret_key')
 */
class ValidateSecretKey
{
    /**
     * @param Request $request
     * @param Closure $next
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        $provided = $request->header('X-SUPER-SECRET-KEY');
        $expected = config('services.pokemon.super_secret_key');

        if (!$provided) {
            return response()->json([
                'error'   => 'missing_secret_key',
                'message' => 'X-SUPER-SECRET-KEY header jest wymagany',
            ], Response::HTTP_UNAUTHORIZED);
        }

        if (!hash_equals((string)$expected, (string)$provided)) {
            return response()->json([
                'error'   => 'invalid_secret_key',
                'message' => 'Podany klucz jest niepoprawny',
            ], Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
