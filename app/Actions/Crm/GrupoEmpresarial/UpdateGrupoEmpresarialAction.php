<?php
namespace App\Actions\Crm\GrupoEmpresarial;

use App\Models\Crm\GrupoEmpresarial;
use App\Models\Crm\Pessoa;
use App\Repositories\Crm\GrupoEmpresarialRepository;
use Illuminate\Support\Facades\DB;

class UpdateGrupoEmpresarialAction
{
    public function __construct(
        private GrupoEmpresarialRepository $repo
    ) {}

    public function execute(string $uuid, array $data): GrupoEmpresarial
    {
        $grupoEmpresarial = $this->repo->findByUuidOrFail($uuid);

        return DB::transaction(function () use ($grupoEmpresarial, $data) {
            $grupoEmpresarial->update([
                'nome' => $data['nome'],
                'ativo' => $data['ativo'],
            ]);

            if (array_key_exists('empresa_uuids', $data)) {
                $empresaUuids = array_values(array_unique($data['empresa_uuids']));
                $timestamp = now();

                Pessoa::query()
                    ->where('grupo_empresarial_uuid', $grupoEmpresarial->uuid)
                    ->when(
                        $empresaUuids !== [],
                        fn($query) => $query->whereNotIn('uuid', $empresaUuids)
                    )
                    ->update([
                        'grupo_empresarial_uuid' => null,
                        'updated_at' => $timestamp,
                    ]);

                if ($empresaUuids !== []) {
                    Pessoa::query()
                        ->whereIn('uuid', $empresaUuids)
                        ->update([
                            'grupo_empresarial_uuid' => $grupoEmpresarial->uuid,
                            'updated_at' => $timestamp,
                        ]);
                }
            }

            return $grupoEmpresarial->fresh();
        });
    }
}
