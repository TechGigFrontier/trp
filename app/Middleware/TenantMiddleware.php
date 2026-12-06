<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Core\Tenant;

final class TenantMiddleware
{
    public static function resolve(Request $request): void
    {
        Tenant::resolve($request);
    }

    /** @param callable(Request): Response $next */
    public function handle(Request $request, callable $next): Response
    {
        Tenant::resolve($request);
        return $next($request);
    }
}
