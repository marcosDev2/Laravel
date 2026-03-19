<?php

namespace App\Actions\Comercial\Pipeline;

use App\Actions\Comercial\Pipeline\Concerns\FormatsPipeline;
use App\Repositories\Comercial\PipelineRepository;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ListPipelineAction
{
    use FormatsPipeline;

    public function __construct(private readonly PipelineRepository $repository)
    {
    }

    public function execute(array $params = []): LengthAwarePaginator
    {
        $perPage = (int) ($params['per_page'] ?? 15);
        $paginator = $this->repository->paginate($params, $perPage);
        $paginator->setCollection(new Collection(array_map(
            fn ($pipeline) => $this->formatPipelineKanbanCard($pipeline),
            $paginator->items()
        )));

        return $paginator;
    }
}
