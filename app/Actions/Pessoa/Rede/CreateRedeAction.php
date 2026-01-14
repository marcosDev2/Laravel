<?php
namespace App\Actions\Pessoa\Rede;

use App\Models\Pessoa\RedePosto;
use App\Repositories\Pessoa\Rede\RedeRepository;
use App\Services\Pessoa\Rede\RedeValidator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;


class CreateRedeAction
{
  public function __construct(
    private RedeRepository $repo,
    private RedeValidator $validator
  ) {
  }

public function execute(array $data): array
{
    return DB::transaction(function () use ($data) {

        $uuid = (string) Str::uuid();

        DB::table('pessoa.rede')->insert([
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
