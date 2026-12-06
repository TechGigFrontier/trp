<?php

declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\Tenant;
use App\Core\Validator;
use App\Core\View;

final class AuthController
{
    /** @param array<string, string> $params */
    public function showLogin(Request $request, array $params = []): Response
    {
        $html = View::render('auth/login', [
            'title' => 'Sign in',
            'tenantName' => Tenant::name(),
            'primaryColor' => Tenant::primaryColor(),
            'error' => null,
            'email' => '',
            'csrf' => Csrf::field(),
        ], 'layouts/guest');

        return Response::html($html);
    }

    /** @param array<string, string> $params */
    public function login(Request $request, array $params = []): Response
    {
        $email = trim((string) $request->input('email', ''));
        $password = (string) $request->input('password', '');

        $validator = new Validator();
        if (!$validator->validate(
            ['email' => $email, 'password' => $password],
            ['email' => 'required|email', 'password' => 'required|min:6']
        )) {
            return Response::html(View::render('auth/login', [
                'title' => 'Sign in',
                'tenantName' => Tenant::name(),
                'primaryColor' => Tenant::primaryColor(),
                'error' => $validator->firstError(),
                'email' => $email,
                'csrf' => Csrf::field(),
            ], 'layouts/guest'));
        }

        if (!Auth::attempt($email, $password)) {
            return Response::html(View::render('auth/login', [
                'title' => 'Sign in',
                'tenantName' => Tenant::name(),
                'primaryColor' => Tenant::primaryColor(),
                'error' => 'Invalid email or password.',
                'email' => $email,
                'csrf' => Csrf::field(),
            ], 'layouts/guest'), 422);
        }

        return Response::redirect(url('/dashboard'));
    }

    /** @param array<string, string> $params */
    public function logout(Request $request, array $params = []): Response
    {
        Auth::logout();
        return Response::redirect(url('/login'));
    }
}
