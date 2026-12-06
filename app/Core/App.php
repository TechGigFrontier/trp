<?php

declare(strict_types=1);

namespace App\Core;

final class App
{
    private Router $router;

    public function __construct(private readonly string $basePath)
    {
        Config::load($basePath);
        date_default_timezone_set((string) Config::get('timezone', 'Asia/Kolkata'));
        $this->router = new Router();
    }

    public function router(): Router
    {
        return $this->router;
    }

    public function run(): void
    {
        $request = Request::capture();

        try {
            Auth::startSession();
            \App\Middleware\TenantMiddleware::resolve($request);

            $response = $this->router->dispatch($request);
            $response->send();
        } catch (\Throwable $e) {
            $this->handleException($e, $request);
        }
    }

    private function handleException(\Throwable $e, Request $request): void
    {
        $debug = (bool) Config::get('app_debug', false);
        $message = $debug ? $e->getMessage() : 'Server error';
        $logDir = $this->basePath . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'logs';
        if (is_dir($logDir)) {
            file_put_contents(
                $logDir . DIRECTORY_SEPARATOR . 'app-' . date('Y-m-d') . '.log',
                '[' . date('c') . '] ' . $e . PHP_EOL,
                FILE_APPEND
            );
        }

        if ($request->isApi()) {
            Response::json(['error' => $message], 500)->send();
            return;
        }

        $body = $debug
            ? '<h1>Error</h1><pre>' . htmlspecialchars((string) $e, ENT_QUOTES, 'UTF-8') . '</pre>'
            : '<h1>Something went wrong</h1>';
        Response::html($body, 500)->send();
    }
}
