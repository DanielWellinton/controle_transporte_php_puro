<?php

declare(strict_types=1);
namespace Config;

class Router
{
    /** @var array<string, array<int, array{pattern: string, regex: string, params: array<int, string>, handler: callable|array, middlewares: array<int, callable>}>> */
    private array $routes = [];

    /** @var array<int, callable> */
    private array $groupMiddlewares = [];

    /** @var callable|null */
    private $notFoundHandler = null;

    public function get(string $path, callable|array $handler, array $middlewares = []): self
    {
        return $this->addRoute('GET', $path, $handler, $middlewares);
    }

    public function post(string $path, callable|array $handler, array $middlewares = []): self
    {
        return $this->addRoute('POST', $path, $handler, $middlewares);
    }

    public function any(string $path, callable|array $handler, array $middlewares = []): self
    {
        foreach (['GET', 'POST', 'PUT', 'PATCH', 'DELETE'] as $method) {
            $this->addRoute($method, $path, $handler, $middlewares);
        }
        return $this;
    }

    public function group(array $middlewares, callable $callback): void
    {
        $previous = $this->groupMiddlewares;
        $this->groupMiddlewares = array_merge($this->groupMiddlewares, $middlewares);

        try {
            $callback($this);
        } finally {
            $this->groupMiddlewares = $previous;
        }
    }

    public function setNotFound(callable $handler): void
    {
        $this->notFoundHandler = $handler;
    }

    public function addRoute(string $method, string $path, callable|array $handler, array $middlewares = []): self
    {
        $method = strtoupper($method);
        $normalized = $this->normalizePath($path);

        $paramNames = [];
        $regexPattern = preg_replace_callback(
            '/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/',
            static function (array $matches) use (&$paramNames): string {
                $paramNames[] = $matches[1];
                return '(?P<' . $matches[1] . '>[^/]+)';
            },
            $normalized
        );

        $this->routes[$method][] = [
            'pattern' => $normalized,
            'regex' => '#^' . $regexPattern . '$#',
            'params' => $paramNames,
            'handler' => $handler,
            'middlewares' => array_merge($this->groupMiddlewares, $middlewares),
        ];

        return $this;
    }

    public function dispatch(string $method, string $uri): mixed
    {
        $method = strtoupper($method);
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $path = $this->normalizePath($path);

        if ($method === 'POST' && isset($_POST['_method']) && is_string($_POST['_method'])) {
            $override = strtoupper($_POST['_method']);
            if (in_array($override, ['PUT', 'PATCH', 'DELETE'], true)) {
                $method = $override;
            }
        }

        foreach ($this->routes[$method] ?? [] as $route) {
            if (preg_match($route['regex'], $path, $matches)) {
                $params = [];
                foreach ($route['params'] as $name) {
                    if (isset($matches[$name])) {
                        $params[$name] = ctype_digit($matches[$name])
                            ? (int) $matches[$name]
                            : $matches[$name];
                    }
                }

                foreach ($route['middlewares'] as $middleware) {
                    $middleware($params);
                }

                return $this->invoke($route['handler'], $params);
            }
        }

        if ($this->notFoundHandler !== null) {
            return ($this->notFoundHandler)($path, $method);
        }

        http_response_code(404);
        echo '404 - Rota não encontrada';
        return null;
    }

    private function invoke(callable|array $handler, array $params): mixed
    {
        if (is_array($handler) && count($handler) === 2) {
            [$classOrObject, $action] = $handler;

            $controller = is_object($classOrObject)
                ? $classOrObject
                : new $classOrObject();

            if (!method_exists($controller, $action)) {
                throw new \RuntimeException("Método {$action} não encontrado no controller.");
            }

            return $controller->$action(...array_values($params));
        }

        return $handler(...array_values($params));
    }

    private function normalizePath(string $path): string
    {
        $trimmed = '/' . trim($path, '/');
        return $trimmed === '//' ? '/' : $trimmed;
    }
}