<?php
namespace App\Actions\Crm\Tms;

use App\Models\Crm\Tms;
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
