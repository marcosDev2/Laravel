<?php

namespace App\Actions\Controladoria\ParametroGlobal;

use App\Repositories\Controladoria\ParametroGlobalRepository;
use Illuminate\Pagination\LengthAwarePaginator;

class ListParametroGlobalAction
{
    public function __construct(private ParametroGlobalRepository $repo)
    {
    }

    public function execute(int $perPage = 15): LengthAwarePaginator
    {
        return $this->repo->paginate($perPage);
    }
}
