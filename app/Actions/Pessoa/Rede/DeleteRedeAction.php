<?php
namespace App\Actions\Pessoa\Rede;

use App\Models\Pessoa\Rede;
use App\Repositories\Pessoa\Rede\RedeRepository;
use Illuminate\Support\Facades\DB;

class DeleteRedeAction
{
  public function __construct(private RedeRepository $repo) {}

  public function execute(int $id): void
  {
    DB::transaction(function () use ($id) {
      $rede = Rede::findOrFail($id);
      $this->repo->delete($rede);
    });
  }
}
