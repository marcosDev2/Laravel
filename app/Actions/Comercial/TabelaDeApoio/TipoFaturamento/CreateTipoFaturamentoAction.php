<?php

namespace App\Actions\Comercial\TabelaDeApoio\TipoFaturamento;

use App\Actions\Comercial\TabelaDeApoio\TipoFaturamento\Concerns\FormatsTipoFaturamento;
use App\Repositories\Comercial\TipoFaturamentoRepository;
use DomainException;
use Illuminate\Support\Facades\DB;

class CreateTipoFaturamentoAction
{
    use FormatsTipoFaturamento;

    public function __construct(private readonly TipoFaturamentoRepository $repository)
    {
    }

    public function execute(array $data): array
    {
        if ($this->repository->existsByNome($data['nome'])) {
            throw new DomainException('Ja existe um tipo de faturamento com este nome.');
        }

        $payload = [
            'nome' => $data['nome'],
            'ativo' => array_key_exists('ativo', $data) ? (bool) $data['ativo'] : true,
        ];

        $tipoFaturamento = DB::transaction(function () use ($payload, $data) {
            $tipoFaturamento = $this->repository->create($payload);
            $tipoFaturamento = $this->repository->replaceDias($tipoFaturamento, $data['dias']);

            return $this->repository->replaceOrigemDocumentos($tipoFaturamento, $data['origem']);
        });

        return ['data' => $this->formatTipoFaturamento($tipoFaturamento)];
    }
}
