<?php

namespace App\Actions\Autorizacao\GrupoEmpresarialTipoPessoaPermitido;

use App\Models\Autorizacao\GrupoEmpresarialTipoPessoaPermitido;
use App\Repositories\Autorizacao\GrupoEmpresarialTipoPessoaPermitidoRepository;
use DomainException;

class UpdateGrupoEmpresarialTipoPessoaPermitidoAction
{
    public function __construct(
        private readonly GrupoEmpresarialTipoPessoaPermitidoRepository $repository,
    ) {
    }

    public function execute(string $id, array $data): GrupoEmpresarialTipoPessoaPermitido
    {
        $tipo = $this->repository->findByIdOrFail($id);

        if (
            array_key_exists('coluna_validacao', $data)
            && $data['coluna_validacao'] !== $tipo->coluna_validacao
            && $tipo->grupos_empresariais_count > 0
        ) {
            throw new DomainException('Nao e permitido alterar a coluna de validacao de um tipo ja vinculado a grupos empresariais.');
        }

        $fields = [];

        foreach (['tipo', 'descricao', 'coluna_validacao', 'ativo'] as $field) {
            if (array_key_exists($field, $data)) {
                $fields[$field] = $data[$field];
            }
        }

        if (!empty($fields)) {
            $tipo->update($fields);
        }

        return $tipo->fresh();
    }
}
