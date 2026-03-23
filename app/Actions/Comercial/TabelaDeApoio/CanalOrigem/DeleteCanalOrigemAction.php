<?php

namespace App\Actions\Comercial\TabelaDeApoio\CanalOrigem;

use App\Repositories\Comercial\CanalOrigemRepository;
use Illuminate\Support\Facades\DB;

class DeleteCanalOrigemAction
{
    public function __construct(private readonly CanalOrigemRepository $repository)
    {
    }

    public function execute(string $uuid): void
    {
        $canalOrigem = $this->repository->findByUuidOrFail($uuid);

        DB::transaction(fn () => $this->repository->delete($canalOrigem));
    }
}
