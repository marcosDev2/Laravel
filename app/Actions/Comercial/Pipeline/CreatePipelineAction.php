<?php

namespace App\Actions\Comercial\Pipeline;

use App\Actions\Comercial\Pipeline\Concerns\FormatsPipeline;
use App\Actions\Comercial\Pipeline\Concerns\ResolvesAuthenticatedUser;
use App\Repositories\Comercial\PipelineRepository;
use App\Services\Comercial\PipelineAuditLogger;
use DomainException;
use Illuminate\Support\Facades\DB;

class CreatePipelineAction
{
    use FormatsPipeline;
    use ResolvesAuthenticatedUser;

    public function __construct(
        private readonly PipelineRepository $repository,
        private readonly PipelineAuditLogger $auditLogger
    ) {
    }

    public function execute(array $data): array
    {
        $this->authenticatedUser();

        $this->assertForeignKeys($data);
        $this->assertPessoaDoesNotHaveBlockingPipeline($data['pessoa_uuid']);

        $pipeline = DB::transaction(function () use ($data) {
            $pipeline = $this->repository->create([
                'canal_origem_uuid' => $data['canal_origem_uuid'],
                'pessoa_uuid' => $data['pessoa_uuid'],
                'consultor_venda_uuid' => $data['consultor_venda_uuid'],
                'nome_contato' => $data['nome_contato'] ?? '',
                'funil' => 1,
                'ativo' => true,
                'visualizada' => false,
            ]);

            $this->repository->createTransacaoFunil($pipeline, 1);
            $this->auditLogger->log($pipeline->uuid, 'create', 'pipeline', $pipeline->uuid, null, $pipeline->toArray());

            return $this->repository->findByUuidWithDetailsOrFail($pipeline->uuid);
        });

        return [
            'data' => $this->formatPipelineDetail($pipeline),
        ];
    }

    private function assertForeignKeys(array $data): void
    {
        if (!$this->repository->canalOrigemAtivoExists($data['canal_origem_uuid'])) {
            throw new DomainException('O canal de origem informado nao foi encontrado ou esta inativo.');
        }

        if (!$this->repository->consultorVendaAtivoExists($data['consultor_venda_uuid'])) {
            throw new DomainException('O consultor de venda informado nao foi encontrado ou esta inativo.');
        }

        if (!$this->repository->pessoaElegivelExists($data['pessoa_uuid'])) {
            throw new DomainException('A pessoa informada precisa estar ativa e ser posto ou transportadora.');
        }
    }

    private function assertPessoaDoesNotHaveBlockingPipeline(string $pessoaUuid): void
    {
        $pipeline = $this->repository->findBlockingPipelineForPessoa($pessoaUuid);
        if (!$pipeline) {
            return;
        }

        throw new DomainException(sprintf(
            'A pessoa informada ja possui pipeline ativa no funil %d - %s.',
            (int) $pipeline->funil,
            $this->funilTitulo((int) $pipeline->funil)
        ));
    }
}
