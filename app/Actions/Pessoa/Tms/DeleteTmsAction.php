<?php
namespace App\Actions\Pessoa\Tms;

use App\Models\Pessoa\Tms;
use Illuminate\Support\Facades\DB;

class DeleteTmsAction
{
  public function execute(int $id): void
  {
    DB::transaction(function () use ($id) {
      $item = Tms::findOrFail($id);
      $item->delete();
    });
  }
}
