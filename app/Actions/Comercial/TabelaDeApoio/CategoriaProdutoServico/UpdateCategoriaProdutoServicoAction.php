<?php

namespace App\Actions\Comercial\TabelaDeApoio\CategoriaProdutoServico;

use App\Repositories\Comercial\CategoriaProdutoServicoRepository;
use DomainException;
use Illuminate\Support\Facades\DB;

class UpdateCategoriaProdutoServicoAction
{
    public function __construct(private readonly CategoriaProdutoServicoRepository $repository)
    {
    }

    public function execute(string $uuid, array $data): array
    {
        $categoriaProdutoServico = $this->repository->findByUuidOrFail($uuid);

        if ($this->repository->existsByNome($data['nome'], $categoriaProdutoServico->uuid)) {
            throw new DomainException('Ja existe uma categoria de produto/servico com este nome.');
        }

        $payload = [
            'nome' => $data['nome'],
        ];

        if (array_key_exists('ativo', $data)) {
            $payload['ativo'] = (bool) $data['ativo'];
        }

        $categoriaProdutoServico = DB::transaction(
            fn () => $this->repository->update($categoriaProdutoServico, $payload)
        );

        return ['data' => $categoriaProdutoServico];
    }
}
