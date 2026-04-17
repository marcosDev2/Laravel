<?php

namespace App\Actions\Controladoria\OperacaoPadrao;

use App\Repositories\Controladoria\OperacaoPadraoRepository;
use App\Services\Controladoria\OperacaoPadraoEmpresaService;
use DomainException;
use Illuminate\Support\Facades\DB;

class UpdateOperacaoPadraoAction
{
    public function __construct(
        private OperacaoPadraoRepository $operacaoRepo,
        private OperacaoPadraoEmpresaService $empresaService,
    ) {
    }

    public function execute(string $uuid, array $data)
    {
        $operacao = $this->operacaoRepo->findByUuid($uuid);
        if (!$operacao) {
            throw new DomainException('Operação padrão não encontrada.');
        }

        return DB::transaction(function () use ($operacao, $data) {
            if (array_key_exists('descricao', $data)) {
                $operacao->descricao = $data['descricao'];
            }
            if (array_key_exists('ativo', $data)) {
                $operacao->ativo = (bool) $data['ativo'];
            }
            if (array_key_exists('precisa_fluxo', $data)) {
                $operacao->precisa_fluxo = (bool) $data['precisa_fluxo'];
            }
            $operacao->save();

            if (!empty($data['empresas'])) {
                foreach ($data['empresas'] as $empresaData) {
                    $this->empresaService->syncFromPayload($operacao, $empresaData);
                }
            }

            return $operacao->fresh()->load('empresas.empresa.pessoa');
        });
    }
}
