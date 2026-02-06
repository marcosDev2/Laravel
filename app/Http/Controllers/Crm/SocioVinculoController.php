<?php

namespace App\Http\Controllers\Crm;

use App\Actions\Crm\Pessoa\VincularSocioAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Crm\Pessoa\VincularSocioRequest;
use App\Http\Requests\Crm\Pessoa\UpdateSocioRequest;
use App\Http\Responses\DataResponse;
use App\Http\Responses\PaginatedResponse;
use App\Models\Crm\Pessoa;
use App\Models\Crm\SocioVinculo;
use DomainException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class SocioVinculoController extends Controller
{
    public function __construct(
        private readonly VincularSocioAction $vincularAction
    ) {}

    /**
     * Lista os sócios vinculados a uma pessoa jurídica
     */
    public function index(string $pessoaJuridicaUuid): JsonResponse
    {
        $pessoa = Pessoa::where('uuid', $pessoaJuridicaUuid)->firstOrFail();
        
        $vinculos = SocioVinculo::with(['pessoaSocio', 'qualificacaoSocio'])
            ->where('pessoa_juridica_uuid', $pessoa->uuid)
            ->get();
        
        return DataResponse::make($vinculos);
    }

    /**
     * Exibe detalhes de um vínculo de sócio específico
     */
    public function show(string $pessoaJuridicaUuid, string $vinculoUuid): JsonResponse
    {
        $pessoa = Pessoa::where('uuid', $pessoaJuridicaUuid)->firstOrFail();
        
        $vinculo = SocioVinculo::with(['pessoaSocio', 'qualificacaoSocio'])
            ->where('uuid', $vinculoUuid)
            ->where('pessoa_juridica_uuid', $pessoa->uuid)
            ->firstOrFail();
        
        return DataResponse::make($vinculo);
    }

    public function listarSociosDisponiveis(string $pessoaJuridicaUuid): JsonResponse
    {
        $q = request()->query('q');
        $perPage = (int) request()->query('per_page', 15);

        $socios = $this->vincularAction->listarSociosDisponiveis($pessoaJuridicaUuid, $q, $perPage);
        return PaginatedResponse::make($socios);
    }

    /**
     * Vincula uma pessoa sócia a uma pessoa jurídica
     */
    public function store(string $pessoaJuridicaUuid, VincularSocioRequest $request): JsonResponse
    {
        try {
            $vinculo = $this->vincularAction->execute($pessoaJuridicaUuid, $request->validated());
            return response()->json($vinculo, Response::HTTP_CREATED);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    /**
     * Atualiza os dados de um vínculo de sócio
     */
    public function update(string $pessoaJuridicaUuid, string $vinculoUuid, UpdateSocioRequest $request): JsonResponse
    {
        try {
            $vinculo = $this->vincularAction->update($pessoaJuridicaUuid, $vinculoUuid, $request->validated());
            return response()->json($vinculo);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    /**
     * Remove o vínculo de um sócio
     */
    public function destroy(string $pessoaJuridicaUuid, string $vinculoUuid): JsonResponse
    {
        try {
            $this->vincularAction->desvincular($pessoaJuridicaUuid, $vinculoUuid);
            return response()->json(null, Response::HTTP_NO_CONTENT);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }
}
