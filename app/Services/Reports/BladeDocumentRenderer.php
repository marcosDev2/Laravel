<?php

namespace App\Services\Reports;

class BladeDocumentRenderer
{
    public function render(array $document): string
    {
        return view('reports.dynamic-json', [
            'document' => $document,
        ])->render();
    }
}
