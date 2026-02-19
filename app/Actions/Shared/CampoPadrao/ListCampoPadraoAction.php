<?php

namespace App\Actions\Shared\CampoPadrao;

use App\Repositories\Shared\CampoPadraoRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListCampoPadraoAction
{
    public function __construct(private CampoPadraoRepository $repo)
    {
    }

    public function execute(int $perPage = 15): LengthAwarePaginator
    {
        return $this->repo->paginate($perPage);
    }
}
