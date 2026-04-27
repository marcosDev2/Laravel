<?php

namespace App\Actions\Comercial\Pipeline;

use App\Actions\Comercial\Pipeline\Concerns\FormatsPipeline;
use App\Actions\Comercial\Pipeline\Concerns\ValidatesPipelineContratoParticipantesEditable;
use App\Models\Comercial\Pipeline\PipelineContratoParticipante;
use App\Models\Crm\Email;
use App\Models\Crm\Pessoa;
use App\Repositories\Comercial\PipelineRepository;
use App\Services\Comercial\PipelineAuditLogger;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UpsertPipelineContratoParticipantesAction
{
    use FormatsPipeline;
    use ValidatesPipelineContratoParticipantesEditable;

    public function __construct(
        private readonly PipelineRepository $repository,
        private readonly PipelineAuditLogger $auditLogger,
    ) {
    }

    public function execute(string $uuid, array $data): array
    {
        $pipeline = $this->repository->findByUuidWithDetailsOrFail($uuid);
        $this->assertCanEditContratoParticipantes($pipeline);

        $before = $this->formatPipelineContratoParticipantes($pipeline);

        DB::transaction(function () use ($pipeline, $data): void {
            PipelineContratoParticipante::query()
                ->where('pipeline_uuid', $pipeline->uuid)
                ->delete();

            foreach ($data['participantes'] as $participanteData) {
                $pessoa = $this->resolvePessoa($participanteData);
                $this->ensurePessoaTipo($pessoa, $participanteData['tipo']);

                PipelineContratoParticipante::query()->create([
                    'uuid' => (string) Str::uuid(),
                    'pipeline_uuid' => $pipeline->uuid,
                    'pessoa_uuid' => $pessoa->uuid,
                    'tipo' => $participanteData['tipo'],
                    'nome' => $participanteData['nome'],
                    'cpf_cnpj' => $participanteData['cpf_cnpj'],
                    'email' => $participanteData['email'],
                ]);
            }
        });

        $pipeline->load('contratoParticipantes.pessoa');
        $after = $this->formatPipelineContratoParticipantes($pipeline);

        $this->auditLogger->log(
            $pipeline->uuid,
            'upsert',
            'pipeline_contrato_participante',
            null,
            ['participantes' => $before],
            ['participantes' => $after]
        );

        return [
            'data' => [
                'pipeline_uuid' => $pipeline->uuid,
                'participantes' => $after,
            ],
        ];
    }

    private function resolvePessoa(array $participanteData): Pessoa
    {
        $pessoa = Pessoa::withTrashed()
            ->where('cpf_cnpj', $participanteData['cpf_cnpj'])
            ->first();

        if ($pessoa !== null) {
            if (method_exists($pessoa, 'trashed') && $pessoa->trashed()) {
                $pessoa->restore();
            }

            return $pessoa;
        }

        $pessoa = Pessoa::query()->create([
            'uuid' => (string) Str::uuid(),
            'internacional' => false,
            'ruc' => null,
            'cpf_cnpj' => $participanteData['cpf_cnpj'],
            'pf_pj' => $this->inferPfPj($participanteData['cpf_cnpj']),
            'nome' => $participanteData['nome'],
            'cliente' => false,
            'fornecedor' => false,
            'frota' => false,
            'motorista' => false,
            'transportadora' => false,
            'posto' => false,
            'prospect' => false,
            'socio' => false,
            'empresa' => false,
            'fiador' => $participanteData['tipo'] === 'FIADOR',
            'representante_legal' => $participanteData['tipo'] === 'REPRESENTANTE_LEGAL',
            'grupo_empresarial_uuid' => null,
            'classificacao_uuid' => null,
            'regiao_uuid' => null,
            'ativo' => true,
        ]);

        Email::query()->create([
            'uuid' => (string) Str::uuid(),
            'pessoa_uuid' => $pessoa->uuid,
            'tipo' => 'COMERCIAL',
            'email' => $participanteData['email'],
            'principal' => true,
            'ativo' => true,
        ]);

        return $pessoa;
    }

    private function ensurePessoaTipo(Pessoa $pessoa, string $tipo): void
    {
        $field = $tipo === 'FIADOR' ? 'fiador' : 'representante_legal';

        if (! (bool) $pessoa->{$field}) {
            $pessoa->update([$field => true]);
        }
    }

    private function inferPfPj(string $cpfCnpj): string
    {
        return strlen($cpfCnpj) === 14 ? 'PJ' : 'PF';
    }
}
