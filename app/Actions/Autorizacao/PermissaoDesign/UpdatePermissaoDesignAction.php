<?php

namespace App\Actions\Autorizacao\PermissaoDesign;

use App\Repositories\Autorizacao\PermissaoDesignRepository;

class UpdatePermissaoDesignAction
{
    public function __construct(private readonly PermissaoDesignRepository $repository)
    {
    }

    public function execute(string $id, array $data): array
    {
        $design = $this->repository->findByIdOrFail($id);

        $update = [];
        if (array_key_exists('slug', $data)) {
            $update['slug'] = mb_strtoupper($data['slug']);
        }
        if (array_key_exists('descricao', $data)) {
            $update['descricao'] = $data['descricao'];
        }
        if (array_key_exists('modulo', $data)) {
            $update['modulo'] = mb_strtoupper($data['modulo']);
        }

        if (!empty($update)) {
            $design->update($update);
        }

        return $design->fresh()->toArray();
    }
}
