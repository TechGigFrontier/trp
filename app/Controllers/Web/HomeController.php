<?php

declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;

final class HomeController
{
    /** @param array<string, string> $params */
    public function index(Request $request, array $params = []): Response
    {
        if (Auth::check()) {
            return Response::redirect(url('/dashboard'));
        }
        return Response::redirect(url('/login'));
    }
}
