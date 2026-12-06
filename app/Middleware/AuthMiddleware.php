<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;

final class AuthMiddleware
{
    /** @param callable(Request): Response $next */
    public function handle(Request $request, callable $next): Response
    {
        if ($request->isApi()) {
            $token = $request->bearerToken();
            if ($token === null || !Auth::attemptApiToken($token)) {
                return Response::json(['error' => 'Unauthenticated'], 401);
            }
            return $next($request);
        }

        if (!Auth::check()) {
            return Response::redirect(url('/login'));
        }

        return $next($request);
    }
}
