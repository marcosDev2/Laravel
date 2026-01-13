<?php
namespace App\Actions\Pessoa\Tms;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateTmsAction
{
  public function execute(array $data): array
  {
    return DB::transaction(function () use ($data) {
      $uuid = (string) Str::uuid();

      DB::table('pessoa.tms')->insert([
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
