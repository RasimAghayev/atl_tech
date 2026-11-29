<?php

declare(strict_types=1);

namespace App\Modules\CallEvent\Http\Middleware;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyApiToken
{
    public function handle(Request $request, \Closure $next): Response
    {
        $token = $request->bearerToken();

        if (! $token || ! $this->isValidToken($token)) {
            return response()->json([
                'error' => 'Unauthorized. Invalid or missing API token.',
            ], 401);
        }

        return $next($request);
    }

    private function isValidToken(string $token): bool
    {
        $validToken = config('call-event.api_token');

        // Fail closed: if no token is configured, reject every request instead
        // of comparing against a weak/empty default.
        if (! is_string($validToken) || $validToken === '') {
            return false;
        }

        return hash_equals($validToken, $token);
    }
}
