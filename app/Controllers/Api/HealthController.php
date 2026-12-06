<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Request;
use App\Core\Response;
use App\Core\Tenant;

final class HealthController
{
    /** @param array<string, string> $params */
    public function index(Request $request, array $params = []): Response
    {
        return Response::json([
            'ok' => true,
            'tenant' => Tenant::current()['slug'] ?? null,
            'app' => Tenant::name(),
            'time' => date('c'),
        ]);
    }
}
