<?php

namespace App\Services\Autorizacao;

use Illuminate\Http\Request;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;

class PermissionRouteService
{
    /**
     * Prefixos de rota que nao geram permissao.
     *
     * @var array<int, string>
     */
    private array $ignoredPrefixes = [
        'auth',
        'health',
        'up',
        'sanctum',
    ];

    public function registeredPermissionPairs(bool $includeSkipped = false): Collection
    {
        return collect(Route::getRoutes()->getRoutes())
            ->filter(fn(LaravelRoute $route) => str_starts_with($route->uri(), 'api/'))
            ->map(function (LaravelRoute $route): array {
                return [
                    'base' => $this->extractBase($route->uri()),
                    'metodos' => collect($route->methods())
                        ->filter(fn(string $metodo) => in_array($metodo, ['GET', 'POST', 'PATCH', 'PUT', 'DELETE'], true))
                        ->values()
                        ->all(),
                    'skip_permission' => $this->shouldSkipRoute($route),
                ];
            })
            ->filter(fn(array $route) => $route['base'] !== '' && ! $this->shouldIgnoreBase($route['base']))
            ->flatMap(function (array $route): Collection {
                return collect($route['metodos'])->map(fn(string $metodo) => [
                    'base' => mb_strtoupper($route['base']),
                    'metodo' => mb_strtoupper($metodo),
                    'skip_permission' => $route['skip_permission'],
                ]);
            })
            ->filter(fn(array $route) => $includeSkipped || ! $route['skip_permission'])
            ->unique(fn(array $route) => $route['base'].'|'.$route['metodo'])
            ->values();
    }

    /**
     * @return array<int, array{base: string, metodo: string}>
     */
    public function skippedPermissionPairs(): array
    {
        return $this->registeredPermissionPairs(includeSkipped: true)
            ->filter(fn(array $route) => $route['skip_permission'])
            ->map(fn(array $route) => [
                'base' => $route['base'],
                'metodo' => $route['metodo'],
            ])
            ->values()
            ->all();
    }

    public function shouldSkipRequest(Request $request): bool
    {
        $route = $request->route();

        return $route instanceof LaravelRoute && $this->shouldSkipRoute($route);
    }

    public function shouldSkipRoute(LaravelRoute $route): bool
    {
        return (bool) ($route->defaults['skip_permission'] ?? false);
    }

    public function extractBase(string $uri): string
    {
        $path = preg_replace('#^api/#', '', $uri) ?? '';

        return collect(explode('/', $path))
            ->filter(fn(string $segment) => ! str_starts_with($segment, '{'))
            ->values()
            ->implode('/');
    }

    public function shouldIgnoreBase(string $base): bool
    {
        foreach ($this->ignoredPrefixes as $prefix) {
            if (str_starts_with($base, $prefix)) {
                return true;
            }
        }

        return false;
    }
}
