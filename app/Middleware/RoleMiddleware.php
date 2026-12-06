<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;

/**
 * Usage in routes: wrap with a factory or check permission inside controller.
 * This middleware accepts a permission via constructor when instantiated as:
 * new RoleMiddleware('dashboard.view')
 * For the router which does `new $middlewareClass()`, use PermissionGate in controllers
 * or register specific subclasses. Phase 0 uses AuthMiddleware + controller can().
 */
final class RoleMiddleware
{
    public function __construct(private readonly ?string $permission = null)
    {
    }

    /** @param callable(Request): Response $next */
    public function handle(Request $request, callable $next): Response
    {
        if (!Auth::check()) {
            if ($request->isApi()) {
                return Response::json(['error' => 'Unauthenticated'], 401);
            }
            return Response::redirect(url('/login'));
        }

        if ($this->permission !== null && !Auth::can($this->permission)) {
            if ($request->isApi()) {
                return Response::json(['error' => 'Forbidden'], 403);
            }
            return Response::html('<h1>403 Forbidden</h1>', 403);
        }

        return $next($request);
    }
}
