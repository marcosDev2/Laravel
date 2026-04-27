<?php

namespace App\Actions\Controladoria\Historico;

use App\Enums\HistoricoTipo;
use App\Repositories\Controladoria\HistoricoRepository;
use App\Repositories\Crm\EmpresaRepository;
use App\Repositories\Controladoria\PlanoDeContaRepository;
use DomainException;
use Illuminate\Support\Str;

class CreateHistoricoAction
{
    public function __construct(
        private HistoricoRepository $repo,
        private EmpresaRepository $empresaRepo,
        private PlanoDeContaRepository $planoRepo,
    ) {
    }

    public function execute(array $data)
    {
        $uuidPessoas = array_values(array_unique(array_filter(
            (array) ($data['uuid_pessoas'] ?? []),
            static fn ($uuid): bool => is_string($uuid) && trim($uuid) !== ''
        )));

        if ($uuidPessoas === []) {
            return [];
        }

        $contaDebitoUuid = null;
        if (!empty($data['conta_debito_indice'])) {
            $plano = $this->planoRepo->findByIndice($data['conta_debito_indice']);
            if (!$plano) {
                throw new DomainException("Conta débito não encontrada: {$data['conta_debito_indice']}");
            }
            $contaDebitoUuid = $plano->uuid;
            $this->assertPlanoSupportsEmpresas($contaDebitoUuid, $uuidPessoas, 'Conta débito');
        }

        $contaCreditoUuid = null;
        if (!empty($data['conta_credito_indice'])) {
            $plano = $this->planoRepo->findByIndice($data['conta_credito_indice']);
            if (!$plano) {
                throw new DomainException("Conta crédito não encontrada: {$data['conta_credito_indice']}");
            }
            $contaCreditoUuid = $plano->uuid;
            $this->assertPlanoSupportsEmpresas($contaCreditoUuid, $uuidPessoas, 'Conta crédito');
        }

        $basePayload = [
            'descricao' => $data['descricao'] ?? null,
            'tipo' => isset($data['tipo']) ? (int) $data['tipo'] : HistoricoTipo::ENTRADA->value,
            'conta_debito_uuid' => $contaDebitoUuid,
            'conta_credito_uuid' => $contaCreditoUuid,
            'created_by' => $data['created_by'] ?? null,
            'ativo' => $data['ativo'] ?? true,
        ];

        $empresaMap = [];
        foreach ($uuidPessoas as $uuidPessoa) {
            $empresa = $this->empresaRepo->findByPessoaUuid($uuidPessoa);
            if (!$empresa) {
                throw new DomainException("Empresa não encontrada para uuid_pessoa: {$uuidPessoa}");
            }

            $empresaMap[$empresa->uuid] = $uuidPessoa;
        }

        // Create single historico and attach empresas if provided
        $payload = array_merge($basePayload, [
            'uuid' => (string) Str::uuid(),
        ]);

        $historico = $this->repo->create($payload);

        if ($empresaMap !== []) {
            foreach ($empresaMap as $uuidPessoa) {
                if ($this->repo->existsDuplicate($uuidPessoa, $basePayload['descricao'], $basePayload['conta_debito_uuid'], $basePayload['conta_credito_uuid'])) {
                    throw new DomainException("Histórico já existe para uuid_pessoa: {$uuidPessoa}");
                }
            }

            $this->repo->attachEmpresas($historico, $empresaMap);
        }

        return $historico;
    }

    private function assertPlanoSupportsEmpresas(string $planoUuid, array $uuidPessoas, string $label): void
    {
        if ($uuidPessoas === []) {
            return;
        }

        if (!$this->planoRepo->supportsAllUuidPessoas($planoUuid, $uuidPessoas)) {
            $mensagem = count($uuidPessoas) > 1
                ? "{$label} informada não é compatível com todas as empresas selecionadas."
                : "{$label} informada não é compatível com a empresa selecionada.";

            throw new DomainException($mensagem);
        }
    }
}
