<?php
namespace App\Actions\Pessoa\QualificacaoSocio;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateQualificacaoSocioAction
{
  public function execute(array $data): array
  {
    return DB::transaction(function () use ($data) {
      $uuid = (string) Str::uuid();

      DB::table('pessoa.qualificacao_socio')->insert([
        'uuid'       => $uuid,
        'nome'       => $data['nome'],
        'ativo'      => $data['ativo'],
        'created_at' => now(),
        'updated_at' => now(),
      ]);

      return [
        'uuid'  => $uuid,
        'nome'  => $data['nome'],
        'ativo' => $data['ativo'],
      ];
    });
  }
}
