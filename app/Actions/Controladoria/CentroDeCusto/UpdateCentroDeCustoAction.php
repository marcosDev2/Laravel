<?php

namespace App\Actions\Controladoria\CentroDeCusto;

use App\Models\Controladoria\EmpresaCentroDeCusto;
use App\Repositories\Controladoria\CentroDeCustoRepository;
use App\Repositories\Crm\Empresa\EmpresaRepository;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UpdateCentroDeCustoAction
{
    public function __construct(
        private CentroDeCustoRepository $repo,
        private EmpresaRepository $empresaRepo
    ) {
    }

    public function execute(string $uuid, array $data)
    {
        $model = $this->repo->findByUuid($uuid);
        if (!$model) {
            throw new DomainException('Centro de custo não encontrado.');
        }

        return DB::transaction(function () use ($model, $data) {
            $payload = [];

            if (array_key_exists('descricao', $data)) {
                $payload['descricao'] = $data['descricao'];
            }

            if (array_key_exists('ativo', $data)) {
                $payload['ativo'] = (bool) $data['ativo'];
            }

            if (!empty($payload)) {
                $model->fill($payload);
                $model->save();
                $model->refresh();
            }

            if (!array_key_exists('empresas_uuid', $data)) {
                return $model;
            }

            $incoming = $data['empresas_uuid'];
            if (!is_array($incoming)) {
                throw new DomainException('empresas_uuid inválido.');
            }

            $incoming = array_values(array_unique(array_filter(
                $incoming,
                fn($value) => is_string($value) && trim($value) !== ''
            )));

            if (empty($incoming)) {
                EmpresaCentroDeCusto::where('centro_de_custo_uuid', $model->uuid)
                    ->where('ativo', true)
                    ->update(['ativo' => false]);

                return $model->refresh();
            }

            $empresaUuids = [];
            foreach ($incoming as $empresaUuid) {
                $empresa = $this->empresaRepo->findByUuid($empresaUuid);
                if (!$empresa) {
                    throw new DomainException("Empresa não encontrada: {$empresaUuid}");
                }
                $empresaUuids[] = $empresa->uuid;
            }

            $empresaUuids = array_values(array_unique($empresaUuids));

            $existing = EmpresaCentroDeCusto::where('centro_de_custo_uuid', $model->uuid)
                ->get()
                ->keyBy('empresa_uuid');

            foreach ($empresaUuids as $empresaUuid) {
                if ($existing->has($empresaUuid)) {
                    $pivot = $existing->get($empresaUuid);
                    if (!$pivot->ativo) {
                        $pivot->ativo = true;
                        $pivot->save();
                    }
                } else {
                    EmpresaCentroDeCusto::create([
                        'uuid' => (string) Str::uuid(),
                        'empresa_uuid' => $empresaUuid,
                        'centro_de_custo_uuid' => $model->uuid,
                        'ativo' => true,
                    ]);
                }
            }

            EmpresaCentroDeCusto::where('centro_de_custo_uuid', $model->uuid)
                ->whereNotIn('empresa_uuid', $empresaUuids)
                ->where('ativo', true)
                ->update(['ativo' => false]);

            return $model->refresh();
        });
    }
}
