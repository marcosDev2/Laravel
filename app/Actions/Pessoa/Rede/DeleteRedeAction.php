<?php
namespace App\Actions\Pessoa\Rede;

use App\Repositories\Pessoa\Rede\RedeRepository;
use App\Models\Pessoa\RedePosto;
use Illuminate\Support\Facades\DB;

class DeleteRedeAction
{
  public function __construct(private RedeRepository $repo) {}

  public function execute(int $id): void
  {
    DB::transaction(function () use ($id) {
      $rede = RedePosto::findOrFail($id);
      $this->repo->delete($rede);
    });
  }
}
