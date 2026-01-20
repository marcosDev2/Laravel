<?php
namespace App\Actions\Crm\Rede;

use App\Models\Crm\Rede;
use App\Repositories\Crm\Rede\RedeRepository;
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
