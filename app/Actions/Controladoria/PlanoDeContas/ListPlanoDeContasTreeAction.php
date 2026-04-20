<?php
namespace App\Actions\Controladoria\PlanoDeContas;

use App\Repositories\Controladoria\PlanoDeContaRepository;

class ListPlanoDeContasTreeAction
{
    public function __construct(
        private PlanoDeContaRepository $repo,
    ) {
    }

    public function execute(?string $q, int $perPage = 15, mixed $uuidPessoas = null): array
    {
        $uuidPessoas = $this->normalizeUuidPessoas($uuidPessoas);
        $raizes = $this->repo->paginateRaizes($q, $perPage, $uuidPessoas);

        // para cada raiz, carrega suas subcontas e monta árvore
        $items = collect($raizes->items())
            ->map(function ($raiz) {
                $raiz->natureza_do_indice = $this->extractNaturezaFromIndice($raiz->indice);
                return $raiz;
            })
            ->groupBy(function ($raiz) {
                return $raiz->natureza_do_indice ?? $raiz->natureza_da_conta;
            })
            ->sortKeys(SORT_NUMERIC)
            ->map(function ($raizesDaNatureza, $natureza) use ($uuidPessoas) {
                $naturezaInt = (int) $natureza;
                // evitar criar várias entradas para o mesmo indice (vém duplicado por empresa)
                $raizesUnicas = collect($raizesDaNatureza)->unique('indice')->values();
                $indices = $raizesUnicas->pluck('indice')->all();

                $raizesFiltradas = $raizesUnicas->filter(function ($raiz) use ($indices) {
                    return $this->isTrueRoot($raiz->indice, $indices);
                });

                $contas = $raizesFiltradas
                    ->flatMap(function ($raiz) use ($naturezaInt, $uuidPessoas) {
                        $tree = $this->buildTreeFromRoot($raiz, $uuidPessoas);

                        $indiceNatureza = $this->extractNaturezaFromIndice($tree['indice']);
                        if ($indiceNatureza !== null && $indiceNatureza !== $naturezaInt) {
                            return [];
                        }

                        if ($uuidPessoas !== []) {
                            $tree = $this->filterTreeByUuidPessoas($tree, $uuidPessoas);
                            if ($tree === null) {
                                return [];
                            }
                        }

                        if ($this->matchesNatureza($tree['indice'], $naturezaInt)) {
                            return $tree['sub_contas'];
                        }

                        return [$tree];
                    })
                    ->values()
                    ->all();

                return [
                    'natureza_da_conta' => $naturezaInt,
                    'contas' => $contas,
                ];
            })
            ->values()
            ->all();

        return [
            'data' => $items,
        ];
    }

    private function buildTreeFromRoot($raiz, array $uuidPessoas = []): array
    {
        // busca TODAS subcontas dessa raiz
        $subs = $this->repo->getSubContas($raiz->indice, $uuidPessoas);

        // busca vínculos (empresas + saldos) apenas para a raiz
        $vinculosRaiz = $this->repo->getVinculosByIndice($raiz->indice, $uuidPessoas);

        // junta raiz + vínculos da raiz + subs numa coleção só
        $all = collect([$raiz])->merge($vinculosRaiz)->merge($subs)->sortBy('indice')->values();

        $uuids = $all->pluck('uuid')->filter()->unique()->values()->all();
        $dadosBancariosMap = $this->repo->getDadosBancariosByPlanoUuids($uuids)
            ->keyBy('plano_de_contas_uuid');

        return $this->buildTree($all, $raiz->indice, $dadosBancariosMap);
    }

    private function buildTree($all, string $rootIndice, $dadosBancariosMap): array
    {
        $nodes = [];

        foreach ($all as $row) {
            if (!isset($nodes[$row->indice])) {
                $nodes[$row->indice] = $this->makeNodeSkeleton(
                    $row,
                    $dadosBancariosMap->get($row->uuid)
                );
            }

            $this->appendAggregations($nodes[$row->indice], $row);
        }

        $childrenMap = $this->buildChildrenMap($nodes, $rootIndice);

        return $this->assembleNode($rootIndice, $nodes, $childrenMap);
    }

    private function makeNodeSkeleton($row, $dadosBancarios): array
    {
        return [
            'uuid' => $row->uuid,
            'uuid_pessoas' => [],
            'saldos_iniciais' => [],
            'ativo' => (bool) $row->ativo,
            'indice' => $row->indice,
            'indice_cosif' => $row->indice_cosif ?? null,
            'indice_contabilidade' => $row->indice_contabilidade ?? null,
            'descricao' => $row->descricao,
            'conta_sintetica' => (bool) $row->conta_sintetica,
            'conta_fluxo' => (bool) $row->conta_fluxo,
            'conta_bancaria' => (bool) $row->conta_bancaria,
            'dados_bancarios' => $this->formatDadosBancarios($dadosBancarios),
            'sub_contas' => [],
        ];
    }

    private function appendAggregations(array &$node, $row): void
    {
        $uuidPessoa = $row->uuid_pessoa ?? null;
        if ($uuidPessoa && !in_array($uuidPessoa, $node['uuid_pessoas'], true)) {
            $node['uuid_pessoas'][] = $uuidPessoa;
        }

        if (!$uuidPessoa) {
            return;
        }

        foreach ($node['saldos_iniciais'] as $saldo) {
            if ($saldo['uuid_pessoa'] === $uuidPessoa) {
                return;
            }
        }

        $node['saldos_iniciais'][] = [
            'uuid_pessoa' => $uuidPessoa,
            'saldo_inicial' => isset($row->saldo_inicial) ? (float) $row->saldo_inicial : 0.0,
            'data_saldo_inicial' => $row->data_saldo_inicial ?? null,
        ];
    }

    private function buildChildrenMap(array $nodes, string $rootIndice): array
    {
        $map = [];

        foreach (array_keys($nodes) as $indice) {
            if ($indice === $rootIndice) {
                continue;
            }

            $parent = $this->extractParentIndice($indice);
            if (!$parent || !isset($nodes[$parent])) {
                continue;
            }

            $map[$parent][] = $indice;
        }

        foreach ($map as &$children) {
            usort($children, 'strnatcmp');
        }

        return $map;
    }

    private function assembleNode(string $indice, array $nodes, array $childrenMap): array
    {
        $node = $nodes[$indice];
        $childIndices = $childrenMap[$indice] ?? [];

        $node['sub_contas'] = array_map(function ($childIndice) use ($nodes, $childrenMap) {
            return $this->assembleNode($childIndice, $nodes, $childrenMap);
        }, $childIndices);

        return $node;
    }

    private function filterTreeByUuidPessoas(array $node, array $uuidPessoas): ?array
    {
        $children = [];
        foreach ($node['sub_contas'] as $child) {
            $filteredChild = $this->filterTreeByUuidPessoas($child, $uuidPessoas);
            if ($filteredChild !== null) {
                $children[] = $filteredChild;
            }
        }

        $node['sub_contas'] = $children;

        $matches = count(array_intersect($uuidPessoas, $node['uuid_pessoas'])) === count($uuidPessoas);
        if ($matches || $children !== []) {
            return $node;
        }

        return null;
    }

    private function extractParentIndice(string $indice): ?string
    {
        $lastDot = strrpos($indice, '.');

        if ($lastDot === false) {
            return null;
        }

        return substr($indice, 0, $lastDot);
    }

    private function isTrueRoot(string $indice, array $indices): bool
    {
        $parent = $this->extractParentIndice($indice);

        if ($parent === null) {
            return true;
        }

        return !in_array($parent, $indices, true);
    }

    private function isTopLevelIndice(string $indice): bool
    {
        return strpos($indice, '.') === false;
    }

    private function matchesNatureza(string $indice, int $natureza): bool
    {
        if (!$this->isTopLevelIndice($indice)) {
            return false;
        }

        return (int) $indice === $natureza;
    }

    private function formatDadosBancarios($dado): ?array
    {
        if (!$dado) {
            return null;
        }

        $dataSaldo = $dado->data_saldo_inicial ?? null;
        $dataSaldoFormatada = $dataSaldo instanceof \DateTimeInterface
            ? $dataSaldo->format('Y-m-d')
            : $dataSaldo;

        return [
            'banco_uuid' => $dado->banco_uuid,
            'agencia' => $dado->agencia,
            'agencia_digito' => $dado->agencia_digito,
            'conta' => $dado->conta,
            'conta_digito' => $dado->conta_digito,
            'data_saldo_inicial' => $dataSaldoFormatada,
            'saldo_inicial' => $dado->saldo_inicial !== null ? (float) $dado->saldo_inicial : null,
        ];
    }

    private function extractNaturezaFromIndice(?string $indice): ?int
    {
        if (empty($indice)) {
            return null;
        }

        $parts = explode('.', $indice);
        $prefix = $parts[0];

        if (!is_numeric($prefix)) {
            return null;
        }

        return (int) $prefix;
    }

    private function normalizeUuidPessoas(mixed $input): array
    {
        if ($input === null) {
            return [];
        }

        if (is_string($input)) {
            $input = str_contains($input, ',')
                ? array_map('trim', explode(',', $input))
                : [trim($input)];
        }

        if (!is_array($input)) {
            return [];
        }

        return array_values(array_unique(array_filter(
            $input,
            static fn ($uuid): bool => is_string($uuid) && trim($uuid) !== ''
        )));
    }
}
