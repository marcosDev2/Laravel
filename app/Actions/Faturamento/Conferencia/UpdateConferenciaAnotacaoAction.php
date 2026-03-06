<?php

namespace App\Actions\Faturamento\Conferencia;

use App\Models\Faturamento\Conferencia\ConferenciaAnotacao;
use App\Repositories\Faturamento\ConferenciaAnotacaoRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpKernel\Exception\HttpException;

class UpdateConferenciaAnotacaoAction
{
    public function __construct(private readonly ConferenciaAnotacaoRepository $repository)
    {
    }

    public function execute(string $lancamentoItemUuid, string $anotacaoUuid, array $payload): array
    {
        try {
            $row = $this->repository->findForLancamentoItemOrFail($lancamentoItemUuid, $anotacaoUuid);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
            abort(404, 'Anotacao nao encontrada.');
        }

        $authUser = Auth::guard('api')->user() ?? Auth::user();
        $currentUser = $authUser?->uuid;
        if (! $currentUser) {
            throw new HttpException(403, 'Usuario nao autenticado.');
        }

        if ($row->usuario_anotacao !== $currentUser) {
            throw new HttpException(403, 'Usuario nao autorizado.');
        }

        $data = [
            'anotacao' => $payload['anotacao'],
        ];
        if (isset($payload['data'])) {
            $data['data'] = Carbon::parse($payload['data']);
        }

        $row = $this->repository->update($row, $data);

        return [
            'data' => [
                'uuid' => $row->uuid,
                'data' => $row->data ? Carbon::parse($row->data)->toDateTimeString() : null,
                'usuario_anotacao' => $row->usuario_anotacao,
                'nome_usuario' => $row->usuario?->nome,
                'anotacao' => $row->anotacao,
            ],
        ];
    }
}
