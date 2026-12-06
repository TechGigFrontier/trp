<?php

declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Tenant;
use App\Core\View;

final class DashboardController
{
    /** @param array<string, string> $params */
    public function index(Request $request, array $params = []): Response
    {
        if (!Auth::can('dashboard.view')) {
            return Response::html('<h1>403 Forbidden</h1><p>You do not have access to the dashboard.</p>', 403);
        }

        $user = Auth::user();
        $html = View::render('dashboard/index', [
            'title' => 'Dashboard',
            'tenantName' => Tenant::name(),
            'primaryColor' => Tenant::primaryColor(),
            'user' => $user,
            'roles' => Auth::roles(),
            'permissions' => Auth::permissions(),
        ]);

        return Response::html($html);
    }
}
