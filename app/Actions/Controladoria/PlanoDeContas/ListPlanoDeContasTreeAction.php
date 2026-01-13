<?php
namespace App\Actions\Controladoria\PlanoDeContas;

use App\Repositories\Controladoria\PlanoDeContaRepository;

class ListPlanoDeContasTreeAction
{
    public function __construct(
        private PlanoDeContaRepository $repo
    ) {
    }

    public function execute(?string $q, int $perPage = 15): array
    {
        $raizes = $this->repo->paginateRaizes($q, $perPage);

        // para cada raiz, carrega suas subcontas e monta árvore
        $items = collect($raizes->items())
            ->groupBy('natureza_da_conta')
            ->sortKeys()
            ->map(function ($raizesDaNatureza, $natureza) {
                // evitar criar várias entradas para o mesmo indice (vém duplicado por empresa)
                $raizesUnicas = collect($raizesDaNatureza)->unique('indice')->values();

                $contas = $raizesUnicas->map(function ($raiz) {
                    return $this->buildTreeFromRoot($raiz);
                })->values()->all();

                return [
                    'natureza_da_conta' => (int) $natureza,
                    'contas' => $contas,
                ];
            })
            ->values()
            ->all();

        return [
            'data' => $items,
        ];
    }

    private function buildTreeFromRoot($raiz): array
    {
        // busca TODAS subcontas dessa raiz
        $subs = $this->repo->getSubContas($raiz->indice);

        // busca vínculos (empresas + saldos) apenas para a raiz
        $vinculosRaiz = $this->repo->getVinculosByIndice($raiz->indice);

        // junta raiz + vínculos da raiz + subs numa coleção só
        $all = collect([$raiz])->merge($vinculosRaiz)->merge($subs)->sortBy('indice')->values();

        return $this->buildTree($all, $raiz->indice);
    }

    private function buildTree($all, string $rootIndice): array
    {
        // índice => nó
        $map = [];
        foreach ($all as $row) {
            // se já existe, apenas agrega uuid_empresa e saldos
            if (isset($map[$row->indice])) {
                $uuidEmp = $row->uuid_empresa ?? null;
                if ($uuidEmp && !in_array($uuidEmp, $map[$row->indice]['uuid_empresa'], true)) {
                    $map[$row->indice]['uuid_empresa'][] = $uuidEmp;
                }

                // agrega saldo inicial por empresa (se vier) evitando duplicados
                if (!empty($row->uuid_empresa)) {
                    $exists = false;
                    foreach ($map[$row->indice]['saldos_iniciais'] as $s) {
                        if ($s['uuid_empresa'] === $row->uuid_empresa) {
                            $exists = true;
                            break;
                        }
                    }
                    if (!$exists) {
                        $map[$row->indice]['saldos_iniciais'][] = [
                            'uuid_empresa' => $row->uuid_empresa,
                            'saldo_inicial' => isset($row->saldo_inicial) ? (float) $row->saldo_inicial : 0.0,
                            'data_saldo_inicial' => $row->data_saldo_inicial ?? null,
                        ];
                    }
                }

                // opcional: mapear uuid por empresa_id se disponível
                if (isset($row->empresa_id)) {
                    // $map[$row->indice]['uuids_por_empresa'][$row->empresa_id] = $row->uuid;
                }
                continue;
            }

            $uuidEmpArray = [];
            $saldos = [];
            if (!empty($row->uuid_empresa)) {
                $uuidEmpArray[] = $row->uuid_empresa;
                $saldos[] = [
                    'uuid_empresa' => $row->uuid_empresa,
                    'saldo_inicial' => isset($row->saldo_inicial) ? (float) $row->saldo_inicial : 0.0,
                    'data_saldo_inicial' => $row->data_saldo_inicial ?? null,
                ];
            }

            $map[$row->indice] = [
                'uuid' => $row->uuid,
                'uuid_empresa' => $uuidEmpArray,
                'saldos_iniciais' => $saldos, // agora é array de objetos
                // 'uuids_por_empresa' => isset($row->empresa_id) ? [$row->empresa_id => $row->uuid] : [],
                'ativo' => (bool) $row->ativo,
                'natureza_da_conta' => (int) $row->natureza_da_conta,
                'indice' => $row->indice,
                'descricao' => $row->descricao,
                'conta_sintetica' => (bool) $row->conta_sintetica,
                'conta_fluxo' => (bool) $row->conta_fluxo,
                'conta_bancaria' => (bool) $row->conta_bancaria,
                'sub_contas' => [],
            ];
        }

        // linka filho no pai
        foreach (array_keys($map) as $indice) {
            if ($indice === $rootIndice)
                continue;

            $pai = preg_replace('/\.\d+$/', '', $indice); // tira o último ".x"
            if (isset($map[$pai])) {
                $map[$pai]['sub_contas'][] = &$map[$indice];
            }
        }

        // garante que uuid_empresa exista como array no nó root retornado
        if (!isset($map[$rootIndice])) {
            return [
                'uuid' => null,
                'uuid_empresa' => [],
                // 'uuids_por_empresa' => [],
                'saldos_iniciais' => [],
                'ativo' => true,
                'natureza_da_conta' => 0,
                'indice' => $rootIndice,
                'descricao' => '',
                'conta_sintetica' => false,
                'conta_fluxo' => false,
                'conta_bancaria' => false,
                'sub_contas' => [],
            ];
        }

        return $map[$rootIndice];
    }
}
