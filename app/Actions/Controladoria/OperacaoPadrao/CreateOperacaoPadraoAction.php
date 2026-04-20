<?php

namespace App\Actions\Controladoria\OperacaoPadrao;

use App\Repositories\Controladoria\OperacaoPadraoRepository;
use App\Services\Controladoria\OperacaoPadraoEmpresaService;
use Illuminate\Support\Str;

class CreateOperacaoPadraoAction
{
    public function __construct(
        private OperacaoPadraoRepository $operacaoRepo,
        private OperacaoPadraoEmpresaService $empresaService,
    ) {
    }

    public function execute(array $data)
    {
        $operacao = $this->operacaoRepo->create([
            'uuid' => (string) Str::uuid(),
            'descricao' => $data['descricao'],
            'precisa_fluxo' => $data['precisa_fluxo'] ?? false,
            'ativo' => $data['ativo'] ?? true,
        ]);

        foreach ($data['empresas'] as $empresaData) {
            $this->empresaService->create($operacao, $empresaData);
        }

        return $operacao->load('empresas.empresa.pessoa');
    }
}
