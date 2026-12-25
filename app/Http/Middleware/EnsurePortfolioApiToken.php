<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePortfolioApiToken
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = trim((string) config('portfolio.api_token'));

        if ($token === '') {
            return new JsonResponse([
                'message' => 'Portfolio API token is not configured.',
            ], 503);
        }

        $bearer = $request->bearerToken();

        if (! is_string($bearer) || ! hash_equals($token, $bearer)) {
            return new JsonResponse([
                'message' => 'Unauthenticated.',
            ], 401, ['WWW-Authenticate' => 'Bearer']);
        }

        return $next($request);
    }
}
