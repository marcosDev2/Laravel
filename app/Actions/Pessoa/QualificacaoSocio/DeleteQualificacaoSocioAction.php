<?php
namespace App\Actions\Pessoa\QualificacaoSocio;

use App\Models\Pessoa\QualificacaoSocio;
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
