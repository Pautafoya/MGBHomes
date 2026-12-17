<?php
declare(strict_types=1);

/** Registered routes: [method, pattern, handler]. */
function routes(?array $add = null): array
{
    static $routes = [];
    if ($add) {
        $routes[] = $add;
    }
    return $routes;
}

/** Register a route. {name} matches one path segment and is passed to the handler. */
function route(string $method, string $pattern, callable $handler): void
{
    $regex = '#^' . preg_replace('/\{[a-z]+\}/', '([A-Za-z0-9-]+)', $pattern) . '$#';
    routes([$method, $regex, $handler]);
}

function dispatch(string $method, string $path): void
{
    $method = $method === 'HEAD' ? 'GET' : $method;
    foreach (routes() as [$m, $regex, $handler]) {
        if ($m === $method && preg_match($regex, $path, $args)) {
            $handler(...array_slice($args, 1));
            return;
        }
    }
    not_found();
}
