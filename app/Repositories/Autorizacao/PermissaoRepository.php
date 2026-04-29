<?php

namespace App\Repositories\Autorizacao;

use App\Models\Autorizacao\Permissao;
use App\Services\Autorizacao\PermissionRouteService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class PermissaoRepository
{
    public function __construct(
        private readonly PermissionRouteService $permissionRouteService,
    ) {
    }

    public function paginate(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        $base = $filters['base'] ?? null;
        $metodo = $filters['metodo'] ?? null;
        $campo = $filters['campo'] ?? null;

        $query = Permissao::query();
        $this->excludeSkippedRoutePermissions($query);

        return $query
            ->when($base, fn($query) => $query->where('base', 'ilike', "%{$base}%"))
            ->when($metodo, fn($query) => $query->where('metodo', 'ilike', "%{$metodo}%"))
            ->when($campo, fn($query) => $query->where('campo', 'ilike', "%{$campo}%"))
            ->orderBy('base')
            ->orderBy('metodo')
            ->paginate($perPage);
    }

    public function findByIdOrFail(string $id): Permissao
    {
        return Permissao::where('uuid', $id)->firstOrFail();
    }

    public function tree(array $filters = []): array
    {
        $base = $filters['base'] ?? null;
        $metodo = $filters['metodo'] ?? null;
        $campo = $filters['campo'] ?? null;

        $query = Permissao::query()
            ->select(['uuid', 'base', 'metodo'])
            ->when($base, fn($query) => $query->where('base', 'ilike', "%{$base}%"))
            ->when($metodo, fn($query) => $query->where('metodo', 'ilike', "%{$metodo}%"))
            ->when($campo, fn($query) => $query->where('campo', 'ilike', "%{$campo}%"));

        $this->excludeSkippedRoutePermissions($query);

        $permissoes = $query
            ->orderBy('base')
            ->orderBy('metodo')
            ->get();

        $areas = $permissoes
            ->groupBy(fn(Permissao $permissao) => $this->areaKey((string) $permissao->base))
            ->map(fn(Collection $areaPermissoes, string $areaKey) => [
                'key' => $areaKey,
                'label' => $this->humanizeKey($areaKey),
                'children' => $areaPermissoes
                    ->groupBy(fn(Permissao $permissao) => (string) $permissao->base)
                    ->map(function (Collection $resourcePermissoes, string $resource) {
                        $resourceKey = $this->resourceKey($resource);

                        return [
                            'key' => $resourceKey,
                            'label' => $this->humanizeKey($resourceKey),
                            'resource' => Str::of($resource)->lower()->value(),
                            'actions' => $resourcePermissoes
                                ->map(fn(Permissao $permissao) => [
                                    'method' => Str::of((string) $permissao->metodo)->lower()->value(),
                                    'uuid' => $permissao->uuid,
                                ])
                                ->sortBy(fn(array $action) => $this->methodSortOrder($action['method']))
                                ->values()
                                ->all(),
                        ];
                    })
                    ->sortBy('resource')
                    ->values()
                    ->all(),
            ])
            ->sortBy('key')
            ->values()
            ->all();

        return [
            'data' => [
                'areas' => $areas,
            ],
        ];
    }

    private function excludeSkippedRoutePermissions(Builder $query): void
    {
        foreach ($this->permissionRouteService->skippedPermissionPairs() as $pair) {
            $query->where(function (Builder $builder) use ($pair) {
                $builder->where('base', '!=', $pair['base'])
                    ->orWhere('metodo', '!=', $pair['metodo']);
            });
        }
    }

    private function areaKey(string $resource): string
    {
        $firstSegment = explode('/', Str::of($resource)->lower()->value())[0] ?? '';

        return Str::of($firstSegment)->replace('_', '-')->value();
    }

    private function resourceKey(string $resource): string
    {
        $resourcePath = Str::of($resource)->lower()->replace('_', '-')->value();
        $segments = explode('/', $resourcePath);

        if (count($segments) <= 1) {
            return $segments[0] ?? $resourcePath;
        }

        return implode('-', array_slice($segments, 1));
    }

    private function humanizeKey(string $value): string
    {
        return Str::of($value)
            ->replace(['/', '-', '_'], ' ')
            ->squish()
            ->title()
            ->value();
    }

    private function methodSortOrder(string $method): int
    {
        return match ($method) {
            'get' => 10,
            'post' => 20,
            'put' => 30,
            'patch' => 40,
            'delete' => 50,
            default => 100,
        };
    }
}
