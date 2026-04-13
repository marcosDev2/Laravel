<?php

namespace App\Actions\Autorizacao\PermissaoGrupo;

use App\Models\Autorizacao\PermissaoGrupo;
use App\Services\Autorizacao\PermissaoGrupoAccessService;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class PreviewPermissoesAction
{
    public function __construct(
        private readonly PermissaoGrupoAccessService $accessService,
    ) {
    }

    public function execute(array $grupoIds): array
    {
        $permissoes = $this->accessService->visibleQuery(PermissaoGrupo::query())
            ->with('permissoes:uuid,base,metodo')
            ->whereIn('uuid', $grupoIds)
            ->get()
            ->pluck('permissoes')
            ->flatten()
            ->unique('uuid')
            ->filter(fn ($permissao) => ! empty($permissao->base) && ! empty($permissao->metodo))
            ->values()
            ->all();

        $areas = collect($permissoes)
            ->groupBy(fn ($permissao) => $this->areaKey((string) $permissao->base))
            ->map(fn (Collection $areaPermissoes, string $areaKey) => [
                'key' => $areaKey,
                'label' => $this->humanizeKey($areaKey),
                'children' => $areaPermissoes
                    ->groupBy(fn ($permissao) => (string) $permissao->base)
                    ->map(function (Collection $resourcePermissoes, string $resource) {
                        $resourceKey = $this->resourceKey($resource);

                        return [
                            'key' => $resourceKey,
                            'label' => $this->humanizeKey($resourceKey),
                            'resource' => Str::of($resource)->lower()->value(),
                            'actions' => $resourcePermissoes
                                ->map(fn ($permissao) => [
                                    'method' => Str::of((string) $permissao->metodo)->lower()->value(),
                                    'uuid' => $permissao->uuid,
                                ])
                                ->sortBy(fn (array $action) => $this->methodSortOrder($action['method']))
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

        $resourceCount = collect($areas)
            ->sum(fn (array $area) => count($area['children'] ?? []));

        return [
            'data' => [
                'areas' => $areas,
            ],
            'meta' => [
                'total_permissions' => count($permissoes),
                'total_areas' => count($areas),
                'total_resources' => $resourceCount,
            ],
        ];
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
