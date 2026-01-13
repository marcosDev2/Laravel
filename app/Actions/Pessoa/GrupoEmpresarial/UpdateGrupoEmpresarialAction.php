<?php
namespace App\Actions\Pessoa\GrupoEmpresarial;

use Illuminate\Support\Facades\DB;

class UpdateGrupoEmpresarialAction
{
  public function execute(string $uuid, array $data): array
  {
    return DB::transaction(function () use ($uuid, $data) {
      DB::table('pessoa.grupo_empresarial')
        ->where('uuid', $uuid)
        ->update([
          'nome'       => $data['nome'],
          'ativo'      => $data['ativo'],
          'updated_at' => now(),
        ]);

      $updated = DB::table('pessoa.grupo_empresarial')->where('uuid', $uuid)->first();

      return [
        'uuid'  => $updated->uuid,
        'nome'  => $updated->nome,
        'ativo' => $updated->ativo,
      ];
    });
  }
}
