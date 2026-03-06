<?php

namespace App\Actions\Faturamento\Conferencia;

use App\Models\Faturamento\Conferencia\ConferenciaAnotacao;
use App\Repositories\Faturamento\ConferenciaAnotacaoRepository;
use App\Repositories\Faturamento\LancamentoItemRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpKernel\Exception\HttpException;

class CreateConferenciaAnotacaoAction
{
    public function __construct(
        private readonly LancamentoItemRepository $lancamentoItemRepository,
        private readonly ConferenciaAnotacaoRepository $repository
    ) {
    }

    public function execute(string $lancamentoItemUuid, array $payload): array
    {
        try {
            $this->lancamentoItemRepository->findByUuidOrFail($lancamentoItemUuid);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
            abort(404, 'Lancamento nao encontrado.');
        }

        $now = now();
        $authUser = Auth::guard('api')->user() ?? Auth::user();
        $currentUser = $authUser?->uuid;
        if (!$currentUser) {
            throw new HttpException(403, 'Usuario nao autenticado.');
        }

        $data = [
            'lancamento_item_uuid' => $lancamentoItemUuid,
            'data' => $now,
            'usuario_anotacao' => $currentUser,
            'anotacao' => $payload['anotacao'],
        ];

        $anotacao = $this->repository->create($data)->load('usuario');

        return [
            'data' => [
                'uuid' => $anotacao->uuid,
                'data' => $anotacao->data ? Carbon::parse($anotacao->data)->toDateTimeString() : null,
                'usuario_anotacao' => $anotacao->usuario_anotacao,
                'nome_usuario' => $anotacao->usuario?->nome,
                'anotacao' => $anotacao->anotacao,
            ],
        ];
    }
}
