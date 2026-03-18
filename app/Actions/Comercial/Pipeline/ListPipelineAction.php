<?php

namespace App\Actions\Comercial\Pipeline;

use App\Actions\Comercial\Pipeline\Concerns\FormatsPipeline;
use App\Repositories\Comercial\PipelineRepository;
use Illuminate\Pagination\LengthAwarePaginator;

class ListPipelineAction
{
    use FormatsPipeline;

    public function __construct(private readonly PipelineRepository $repository)
    {
    }

    public function execute(array $params = []): array
    {
        $perPage = (int) ($params['per_page'] ?? 15);
        $paginator = $this->repository->paginate($params, $perPage);

        return [
            'data' => array_map(
                fn ($pipeline) => $this->formatPipelineSummary($pipeline),
                $paginator->items()
            ),
            'meta' => $this->meta($paginator),
        ];
    }

    private function meta(LengthAwarePaginator $paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'from' => $paginator->firstItem(),
            'last_page' => $paginator->lastPage(),
            'path' => $paginator->path(),
            'per_page' => $paginator->perPage(),
            'to' => $paginator->lastItem(),
            'total' => $paginator->total(),
        ];
    }
}
