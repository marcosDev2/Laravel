<?php

namespace App\Actions\Controladoria\CentroDeCusto;

use App\Models\Controladoria\EmpresaCentroDeCusto;
use App\Repositories\Controladoria\CentroDeCustoRepository;
use App\Repositories\Crm\EmpresaRepository;
use App\Repositories\Shared\CampoPadraoRepository;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UpdateCentroDeCustoAction
{
    public function __construct(
        private CentroDeCustoRepository $repo,
        private EmpresaRepository $empresaRepo,
        private CampoPadraoRepository $campoPadraoRepo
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
                if (
                    (bool) $model->ativo === true
                    && (bool) $data['ativo'] === false
                    && $this->isCentroDeCustoVinculadoNosDadosPadraoControladoria($model->uuid)
                ) {
                    throw new DomainException('Não é possível inativar centro de custo vinculado nos dados padrão da controladoria.');
                }

                $payload['ativo'] = (bool) $data['ativo'];
            }

            if (!empty($payload)) {
                $model->fill($payload);
                $model->save();
                $model->refresh();
            }

            $incoming = array_key_exists('uuid_pessoas', $data)
                ? array_values(array_unique(array_filter(
                    (array) $data['uuid_pessoas'],
                    static fn ($uuid): bool => is_string($uuid) && trim($uuid) !== ''
                )))
                : null;

            if ($incoming === null) {
                return $model;
            }

            if (empty($incoming)) {
                EmpresaCentroDeCusto::where('centro_de_custo_uuid', $model->uuid)
                    ->where('ativo', true)
                    ->update(['ativo' => false]);

                return $model->refresh();
            }

            $empresaUuids = [];
            foreach ($incoming as $empresaUuid) {
                $empresa = $this->empresaRepo->findByPessoaUuid($empresaUuid);
                if (!$empresa) {
                    throw new DomainException("Empresa não encontrada para uuid_pessoa: {$empresaUuid}");
                }
                $empresaUuids[$empresa->uuid] = $empresa->pessoa_uuid;
            }

            $existing = EmpresaCentroDeCusto::where('centro_de_custo_uuid', $model->uuid)
                ->get()
                ->keyBy('empresa_uuid');

            foreach ($empresaUuids as $empresaUuid => $uuidPessoa) {
                if ($existing->has($empresaUuid)) {
                    $pivot = $existing->get($empresaUuid);
                    if (!$pivot->ativo) {
                        $pivot->ativo = true;
                    }
                    $pivot->uuid_pessoa = $uuidPessoa;
                    $pivot->save();
                } else {
                    EmpresaCentroDeCusto::create([
                        'uuid' => (string) Str::uuid(),
                        'empresa_uuid' => $empresaUuid,
                        'uuid_pessoa' => $uuidPessoa,
                        'centro_de_custo_uuid' => $model->uuid,
                        'ativo' => true,
                    ]);
                }
            }

            EmpresaCentroDeCusto::where('centro_de_custo_uuid', $model->uuid)
                ->whereNotIn('empresa_uuid', array_keys($empresaUuids))
                ->where('ativo', true)
                ->update(['ativo' => false]);

            return $model->refresh();
        });
    }

    private function isCentroDeCustoVinculadoNosDadosPadraoControladoria(string $centroDeCustoUuid): bool
    {
        $campoPadrao = $this->campoPadraoRepo->first();

        if (!$campoPadrao) {
            return false;
        }

        return $this->containsUuidRecursively($campoPadrao->dados_json_controladoria, $centroDeCustoUuid);
    }

    private function containsUuidRecursively(mixed $value, string $uuid): bool
    {
        if (is_array($value)) {
            foreach ($value as $item) {
                if ($this->containsUuidRecursively($item, $uuid)) {
                    return true;
                }
            }

            return false;
        }

        return is_string($value) && $value === $uuid;
    }
}
