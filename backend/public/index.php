<?php
// backend/public/index.php
// Single PHP entry point / front controller. Routes JSON REST API requests.

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../src/routes.php';

sendSecurityHeaders();
handleCors();
appRestoreSessionFromCookie();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$requestUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$requestUri = rtrim($requestUri, '/');

// Strip /api prefix if present for routing
if ($requestUri === '/api' || str_starts_with($requestUri, '/api/')) {
    $requestUri = substr($requestUri, 4);
}
$requestUri = $requestUri === '' ? '/' : $requestUri;

$route = findRoute($method, $requestUri, $routes);

header('Content-Type: application/json; charset=utf-8');

if ($route === null) {
    http_response_code(404);
    echo json_encode(['error' => 'Not found']);
    exit;
}

// Controllers read path parameters from $_GET['_route_params'].
$_GET['_route_params'] = $route['params'] ?? [];

try {
    $middleware = $route['middleware'] ?? [];
    foreach ($middleware as $middlewareSpec) {
        // Parse middleware specification: 'ClassName' or 'ClassName:key'
        $parts = explode(':', $middlewareSpec, 2);
        $middlewareClass = $parts[0];
        $middlewareKey = $parts[1] ?? null;

        // Pass key as constructor argument for middleware that uses constructor injection
        $instance = $middlewareKey !== null ? new $middlewareClass($middlewareKey) : new $middlewareClass();
        $result = $instance->handle();
        if ($result !== true) {
            http_response_code($result['code'] ?? 401);
            echo json_encode(['error' => $result['message'] ?? 'Unauthorized']);
            exit;
        }
    }

    $controllerClass = $route['controller'];
    $action = $route['action'] ?? 'handle';
    $controller = new $controllerClass();
    $response = $controller->$action();

    if (is_array($response)) {
        http_response_code($response['status'] ?? 200);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($response['body'] ?? $response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    } elseif ($response instanceof \JsonSerializable) {
        http_response_code(200);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($response->jsonSerialize(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    } else {
        http_response_code(200);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['data' => $response], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
} catch (\Throwable $e) {
    error_log(sprintf('API error: %s in %s:%d', $e->getMessage(), $e->getFile(), $e->getLine()));
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Internal server error'], JSON_UNESCAPED_UNICODE);
}

function findRoute(string $method, string $path, array $routes): ?array
{
    foreach ($routes as $route) {
        if ($route['method'] !== $method) {
            continue;
        }

        $pattern = $route['path'];
        $parts = preg_split('/\{([^}]+)\}/', $pattern, -1, PREG_SPLIT_DELIM_CAPTURE);
        $regex = '^';
        foreach ($parts as $i => $part) {
            $regex .= ($i % 2 === 1)
                ? '(?P<' . $part . '>[^/]+)'
                : preg_quote($part, '/');
        }
        $regex .= '$';

        if (preg_match('#' . $regex . '#', $path, $matches)) {
            $route['params'] = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
            return $route;
        }
    }

    return null;
}