<?php
namespace App\Actions\Crm\QualificacaoSocio;

use App\Models\Crm\QualificacaoSocio;
use Illuminate\Support\Facades\DB;

class DeleteQualificacaoSocioAction
{
  public function execute(int $id): void
  {
    DB::transaction(function () use ($id) {
      $item = QualificacaoSocio::findOrFail($id);
      $item->delete();
    });
  }
}
