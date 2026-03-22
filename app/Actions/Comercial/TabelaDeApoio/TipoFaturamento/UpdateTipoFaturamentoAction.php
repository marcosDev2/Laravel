<?php

namespace App\Actions\Comercial\TabelaDeApoio\TipoFaturamento;

use App\Actions\Comercial\TabelaDeApoio\TipoFaturamento\Concerns\FormatsTipoFaturamento;
use App\Repositories\Comercial\TipoFaturamentoRepository;
use DomainException;
use Illuminate\Support\Facades\DB;

class UpdateTipoFaturamentoAction
{
    use FormatsTipoFaturamento;

    public function __construct(private readonly TipoFaturamentoRepository $repository)
    {
    }

    public function execute(string $uuid, array $data): array
    {
        $tipoFaturamento = $this->repository->findByUuidOrFail($uuid);

        if ($this->repository->existsByNome($data['nome'], $tipoFaturamento->uuid)) {
            throw new DomainException('Ja existe um tipo de faturamento com este nome.');
        }

        $payload = [
            'nome' => $data['nome'],
        ];

        if (array_key_exists('ativo', $data)) {
            $payload['ativo'] = (bool) $data['ativo'];
        }

        $tipoFaturamento = DB::transaction(function () use ($tipoFaturamento, $payload, $data) {
            $tipoFaturamento = $this->repository->update($tipoFaturamento, $payload);
            $tipoFaturamento = $this->repository->replaceDias($tipoFaturamento, $data['dias']);

            return $this->repository->replaceOrigemDocumentos($tipoFaturamento, $data['origem']);
        });

        return ['data' => $this->formatTipoFaturamento($tipoFaturamento)];
    }
}
