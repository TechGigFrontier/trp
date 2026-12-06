<?php

declare(strict_types=1);

namespace App\Core;

final class Router
{
    /** @var list<array{methods: list<string>, pattern: string, handler: callable|array{0: class-string, 1: string}, middleware: list<class-string>}> */
    private array $routes = [];

    /** @param callable|array{0: class-string, 1: string} $handler */
    /** @param list<class-string> $middleware */
    public function add(string|array $methods, string $pattern, callable|array $handler, array $middleware = []): void
    {
        $methods = array_map('strtoupper', (array) $methods);
        $this->routes[] = [
            'methods' => $methods,
            'pattern' => $pattern,
            'handler' => $handler,
            'middleware' => $middleware,
        ];
    }

    /** @param callable|array{0: class-string, 1: string} $handler */
    /** @param list<class-string> $middleware */
    public function get(string $pattern, callable|array $handler, array $middleware = []): void
    {
        $this->add('GET', $pattern, $handler, $middleware);
    }

    /** @param callable|array{0: class-string, 1: string} $handler */
    /** @param list<class-string> $middleware */
    public function post(string $pattern, callable|array $handler, array $middleware = []): void
    {
        $this->add('POST', $pattern, $handler, $middleware);
    }

    public function dispatch(Request $request): Response
    {
        $path = rtrim($request->path(), '/') ?: '/';

        foreach ($this->routes as $route) {
            if (!in_array($request->method(), $route['methods'], true)) {
                continue;
            }

            $regex = preg_replace('#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#', '(?P<$1>[^/]+)', $route['pattern']);
            $regex = '#^' . $regex . '$#';

            if (!preg_match($regex, $path, $matches)) {
                continue;
            }

            $params = [];
            foreach ($matches as $key => $value) {
                if (!is_int($key)) {
                    $params[$key] = $value;
                }
            }

            $handler = $this->resolveHandler($route['handler']);

            $pipeline = array_reduce(
                array_reverse($route['middleware']),
                static function (callable $next, string $middlewareClass): callable {
                    return static function (Request $req) use ($middlewareClass, $next): Response {
                        /** @var object{handle: callable} $mw */
                        $mw = new $middlewareClass();
                        return $mw->handle($req, $next);
                    };
                },
                static function (Request $req) use ($handler, $params): Response {
                    return $handler($req, $params);
                }
            );

            return $pipeline($request);
        }

        if ($request->isApi()) {
            return Response::json(['error' => 'Not found'], 404);
        }

        return Response::html('<h1>404 Not Found</h1>', 404);
    }

    /** @param callable|array{0: class-string, 1: string} $handler */
    private function resolveHandler(callable|array $handler): callable
    {
        if (is_callable($handler) && !is_array($handler)) {
            return $handler;
        }

        [$class, $method] = $handler;
        return static function (Request $request, array $params) use ($class, $method): Response {
            $controller = new $class();
            return $controller->$method($request, $params);
        };
    }
}
