<?php
declare(strict_types=1);

namespace App\Core;

final class Router
{
    /** @var array<int,array{0:string,1:string,2:array}> */
    private array $routes = [];

    public function add(string $method, string $pattern, array $handler): void
    {
        $re = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', rtrim($pattern, '/')) . '/?$#';
        $this->routes[] = [$method, $re, $handler];
    }

    public function get(string $p, array $h): void
    {
        $this->add('GET', $p, $h);
    }

    public function post(string $p, array $h): void
    {
        $this->add('POST', $p, $h);
    }

    public function dispatch(string $method, string $path): bool
    {
        foreach ($this->routes as [$m, $re, $h]) {
            if ($m === $method && preg_match($re, $path, $mt)) {
                $params = array_filter($mt, 'is_string', ARRAY_FILTER_USE_KEY);
                [$class, $fn] = $h;
                (new $class())->$fn($params);
                return true;
            }
        }
        return false;
    }
}
