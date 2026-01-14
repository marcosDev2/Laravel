<?php
namespace App\Actions\Pessoa\Bandeira;


use App\Models\Pessoa\BandeiraPosto;
use App\Repositories\Pessoa\Bandeira\BandeiraRepository;
use App\Services\Pessoa\Bandeira\BandeiraValidator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;


class CreateBandeiraAction
{
  public function __construct(
    private BandeiraRepository $repo,
    private BandeiraValidator $validator
  ) {
  }

public function execute(array $data): array
{
    return DB::transaction(function () use ($data) {

        $uuid = (string) Str::uuid();

        DB::table('pessoa.bandeira')->insert([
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
