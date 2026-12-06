<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Config;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;

final class CsrfMiddleware
{
    /** @param callable(Request): Response $next */
    public function handle(Request $request, callable $next): Response
    {
        if ($request->isApi() || !$request->isMethod('POST')) {
            return $next($request);
        }

        $key = (string) Config::get('security.csrf_key', 'csrf_token');
        $token = $request->input($key);
        if (!is_string($token) || !Csrf::validate($token)) {
            return Response::html('<h1>419</h1><p>Invalid CSRF token.</p>', 419);
        }

        return $next($request);
    }
}
