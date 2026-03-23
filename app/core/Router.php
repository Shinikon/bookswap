<?php
class Router
{
    private $routes = [];
    private $params = [];

    public function add($method, $route, $handler)
    {
        // Преобразуем маршрут с параметрами в регулярное выражение
        $route = preg_replace('/\//', '\\/', $route);
        $route = preg_replace('/\{([a-z]+)\}/', '([^\/]+)', $route);
        $route = '/^' . $route . '$/i';

        $this->routes[] = [
            'method' => strtoupper($method),
            'route' => $route,
            'handler' => $handler
        ];
    }

    public function dispatch($method, $uri)
    {
        // Убираем GET параметры из URI
        $uri = parse_url($uri, PHP_URL_PATH);
        $uri = rtrim($uri, '/');

        if (empty($uri)) {
            $uri = '/';
        }

        foreach ($this->routes as $route) {
            if ($route['method'] !== strtoupper($method)) {
                continue;
            }

            if (preg_match($route['route'], $uri, $matches)) {
                // Убираем полное совпадение из matches
                array_shift($matches);

                // Вызываем обработчик с параметрами
                if (is_callable($route['handler'])) {
                    call_user_func_array($route['handler'], $matches);
                    return;
                }
            }
        }

        // Маршрут не найден
        http_response_code(404);
        if (strpos($uri, '/api/') === 0) {
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Маршрут не найден']);
        } else {
            require __DIR__ . '/../../views/404.php';
        }
    }
}
?>