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
        if ($this->repository->existsByNomeAndOrigem($data['nome'], $data['origem'])) {
            throw new DomainException('Ja existe um tipo de faturamento com este nome para esta origem.');
        }

        $payload = [
            'nome' => $data['nome'],
            'origem' => $data['origem'],
            'ativo' => array_key_exists('ativo', $data) ? (bool) $data['ativo'] : true,
        ];

        $tipoFaturamento = DB::transaction(function () use ($payload, $data) {
            $tipoFaturamento = $this->repository->create($payload);

            return $this->repository->replaceDias($tipoFaturamento, $data['dias']);
        });

        return ['data' => $this->formatTipoFaturamento($tipoFaturamento)];
    }
}
