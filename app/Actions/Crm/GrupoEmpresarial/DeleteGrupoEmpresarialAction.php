<?php
namespace App\Actions\Crm\GrupoEmpresarial;

use App\Models\Crm\GrupoEmpresarial;
use Illuminate\Support\Facades\DB;

class DeleteGrupoEmpresarialAction
{
  public function execute(int $id): void
  {
    DB::transaction(function () use ($id) {
      $item = GrupoEmpresarial::findOrFail($id);
      $item->delete();
    });
  }
}
