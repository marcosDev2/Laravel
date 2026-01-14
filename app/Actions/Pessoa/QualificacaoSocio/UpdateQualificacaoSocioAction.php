<?php
namespace App\Actions\Pessoa\QualificacaoSocio;

use Illuminate\Support\Facades\DB;

class UpdateQualificacaoSocioAction
{
  public function execute(string $uuid, array $data): array
  {
    return DB::transaction(function () use ($uuid, $data) {
      DB::table('pessoa.qualificacao_socio')
        ->where('uuid', $uuid)
        ->update([
          'nome'       => $data['nome'],
          'ativo'      => $data['ativo'],
          'updated_at' => now(),
        ]);

      $updated = DB::table('pessoa.qualificacao_socio')->where('uuid', $uuid)->first();

      return [
        'uuid'  => $updated->uuid,
        'nome'  => $updated->nome,
        'ativo' => $updated->ativo,
      ];
    });
  }
}
