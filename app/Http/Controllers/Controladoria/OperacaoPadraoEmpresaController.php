<?php

namespace App\Http\Controllers\Controladoria;

use App\Http\Requests\Controladoria\OperacaoPadrao\StoreOperacaoPadraoEmpresaRequest;
use App\Http\Requests\Controladoria\OperacaoPadrao\UpdateOperacaoPadraoEmpresaRequest;
use App\Models\Controladoria\OperacaoPadrao;
use App\Models\Controladoria\OperacaoPadraoEmpresa;
use App\Repositories\Controladoria\OperacaoPadraoRepository;
use App\Services\Controladoria\OperacaoPadraoEmpresaService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class OperacaoPadraoEmpresaController
{
    public function __construct(
        private OperacaoPadraoEmpresaService $service,
        private OperacaoPadraoRepository $operacaoRepo,
    ) {
    }

    public function indexAll(): JsonResponse
    {
        $operacoes = $this->operacaoRepo->listAll();

        $data = $operacoes->flatMap(function (OperacaoPadrao $operacao) {
            $operacao->loadMissing('empresas.empresa.pessoa', 'empresas.historico', 'empresas.centroDeCusto');
            return $operacao->empresas->map(fn(OperacaoPadraoEmpresa $pivot) => $this->formatPivot($pivot));
        })->values();

        return response()->json(['data' => $data]);
    }

    public function index(OperacaoPadrao $operacaoPadrao): JsonResponse
    {
        $operacaoPadrao->load('empresas.empresa.pessoa', 'empresas.historico', 'empresas.centroDeCusto');

        return response()->json([
            'data' => $this->formatPivot(
                $operacaoPadrao->empresas->first()
            ),
        ]);
    }

    public function store(StoreOperacaoPadraoEmpresaRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();
            $operacaoPadrao = $this->operacaoRepo->findByUuid($data['operacao_padrao_uuid']);
            if (!$operacaoPadrao) {
                throw new DomainException('Operação padrão não encontrada.');
            }

            $pivot = $this->service->create($operacaoPadrao, $data);
            $pivot->loadMissing('empresa.pessoa', 'historico', 'centroDeCusto');

            return response()->json([
                'data' => $this->formatPivot($pivot),
            ], Response::HTTP_CREATED);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function update(
        UpdateOperacaoPadraoEmpresaRequest $request,
        OperacaoPadraoEmpresa $operacaoPadraoEmpresa
    ): JsonResponse {
        try {
            $operacaoPadraoEmpresa->loadMissing('operacao');
            $operacao = $operacaoPadraoEmpresa->operacao;
            if (!$operacao) {
                throw new DomainException('Operação padrão não encontrada.');
            }

            $pivot = $this->service->updateExisting($operacao, $operacaoPadraoEmpresa, $request->validated());
            $pivot->loadMissing('empresa.pessoa', 'historico', 'centroDeCusto');

            return response()->json([
                'data' => $this->formatPivot($pivot),
            ]);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    public function destroy(OperacaoPadraoEmpresa $operacaoPadraoEmpresa): JsonResponse
    {
        try {
            $operacaoPadraoEmpresa->loadMissing('operacao');
            $operacao = $operacaoPadraoEmpresa->operacao;
            if (!$operacao) {
                throw new DomainException('Operação padrão não encontrada.');
            }

            $this->service->delete($operacao, $operacaoPadraoEmpresa);
            return response()->json(null, Response::HTTP_NO_CONTENT);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    private function formatPivot(OperacaoPadraoEmpresa $pivot): array
    {
        $pivot->loadMissing('empresa.pessoa', 'historico', 'centroDeCusto');

        return [
            'uuid' => $pivot->uuid,
            'empresa_uuid' => $pivot->empresa?->uuid,
            'empresa_nome' => $pivot->empresa?->pessoa?->nome,
            'historico_uuid' => $pivot->historico?->uuid,
            'historico_conta_debito_id' => $pivot->historico_conta_debito_id,
            'historico_conta_credito_id' => $pivot->historico_conta_credito_id,
            'centro_de_custo_uuid' => $pivot->centroDeCusto?->uuid,
            'ativo' => (bool) $pivot->ativo,
        ];
    }
}
