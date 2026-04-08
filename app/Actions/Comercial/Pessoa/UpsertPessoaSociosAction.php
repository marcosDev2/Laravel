<?php

namespace App\Actions\Comercial\Pessoa;

use App\Repositories\Comercial\PipelineRepository;
use App\Models\Crm\Pessoa;
use App\Models\Crm\SocioVinculo;
use App\Repositories\Crm\PessoaRepository;
use App\Repositories\Crm\SocioRepository;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UpsertPessoaSociosAction
{
    public function __construct(
        private readonly PipelineRepository $pipelineRepository,
        private readonly PessoaRepository $pessoaRepository,
        private readonly SocioRepository $socioRepository
    ) {
    }

    public function execute(string $pipelineUuid, array $data): array
    {
        $pipeline = $this->pipelineRepository->findByUuid($pipelineUuid);

        if ($pipeline === null) {
            throw new DomainException('Pipeline nao encontrada.');
        }

        if ((int) $pipeline->funil !== 3) {
            throw new DomainException('Os socios so podem ser gerenciados quando a pipeline estiver no funil 3.');
        }

        $pessoaJuridica = $this->pessoaRepository->findByUuid($pipeline->pessoa_uuid);

        if ($pessoaJuridica === null) {
            throw new DomainException('A pessoa vinculada a pipeline nao foi encontrada.');
        }

        if ($pessoaJuridica->pf_pj !== 'PJ') {
            throw new DomainException('Somente pessoas juridicas podem ter socios vinculados.');
        }

        DB::transaction(function () use ($pessoaJuridica, $data): void {
            foreach ($data['socios'] as $socioData) {
                $pessoaSocio = $this->resolvePessoaSocio($pessoaJuridica, $socioData);

                $this->ensureSocioSpecialization($pessoaSocio);

                $vinculo = SocioVinculo::query()->firstOrNew([
                    'pessoa_juridica_uuid' => $pessoaJuridica->uuid,
                    'pessoa_socio_uuid' => $pessoaSocio->uuid,
                ]);

                if (! $vinculo->exists) {
                    $vinculo->uuid = (string) Str::uuid();
                }

                $vinculo->qualificacao_socio_uuid = $socioData['qualificacao'];
                $vinculo->cota = $socioData['cota'];
                $vinculo->save();
            }
        });

        return [
            'data' => [
                'pipeline_uuid' => $pipeline->uuid,
                'pessoa_uuid' => $pessoaJuridica->uuid,
                'socios' => $this->formatSocios($pessoaJuridica->uuid)->all(),
            ],
        ];
    }

    private function resolvePessoaSocio(Pessoa $pessoaJuridica, array $socioData): Pessoa
    {
        $pessoaSocio = Pessoa::query()
            ->where('cpf_cnpj', $socioData['cpf_cnpj'])
            ->first();

        if ($pessoaSocio !== null && $pessoaSocio->uuid === $pessoaJuridica->uuid) {
            throw new DomainException('Uma pessoa juridica nao pode ser socia de si mesma.');
        }

        if ($pessoaSocio !== null) {
            return $pessoaSocio;
        }

        return $this->pessoaRepository->create([
            'uuid' => (string) Str::uuid(),
            'cpf_cnpj' => $socioData['cpf_cnpj'],
            'pf_pj' => $this->inferPfPj($socioData['cpf_cnpj']),
            'nome' => $socioData['nome'],
            'socio' => true,
            'ativo' => true,
        ]);
    }

    private function ensureSocioSpecialization(Pessoa $pessoaSocio): void
    {
        if (! $pessoaSocio->socio) {
            $pessoaSocio->update(['socio' => true]);
        }

        if (! $this->socioRepository->existsByPessoaUuid($pessoaSocio->uuid)) {
            $this->socioRepository->create([
                'uuid' => (string) Str::uuid(),
                'pessoa_uuid' => $pessoaSocio->uuid,
            ]);
        }
    }

    private function inferPfPj(string $cpfCnpj): string
    {
        return strlen($cpfCnpj) === 14 ? 'PJ' : 'PF';
    }

    private function formatSocios(string $pessoaJuridicaUuid): Collection
    {
        return SocioVinculo::query()
            ->with(['pessoaSocio', 'qualificacaoSocio'])
            ->where('pessoa_juridica_uuid', $pessoaJuridicaUuid)
            ->orderBy('id')
            ->get()
            ->map(function (SocioVinculo $vinculo): array {
                return [
                    'uuid' => $vinculo->uuid,
                    'cota' => $vinculo->cota,
                    'pessoa' => [
                        'uuid' => $vinculo->pessoaSocio?->uuid,
                        'nome' => $vinculo->pessoaSocio?->nome,
                        'cpf_cnpj' => $vinculo->pessoaSocio?->cpf_cnpj,
                        'pf_pj' => $vinculo->pessoaSocio?->pf_pj,
                    ],
                    'qualificacao' => [
                        'uuid' => $vinculo->qualificacaoSocio?->uuid,
                        'nome' => $vinculo->qualificacaoSocio?->nome,
                    ],
                ];
            });
    }
}
