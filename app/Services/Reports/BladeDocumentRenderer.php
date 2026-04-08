<?php

namespace App\Services\Reports;

class BladeDocumentRenderer
{
    public function render(array $layout, array $context = []): string
    {
        return view('reports.dynamic-json', [
            'layout' => $layout,
            'context' => $context,
        ])->render();
    }
}
