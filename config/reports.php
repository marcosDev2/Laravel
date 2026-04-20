<?php

return [
    'dynamic_excel' => [
        'jobs' => [
            'ttl_hours' => env('REPORTS_DYNAMIC_EXCEL_TTL_HOURS', 24),
            'storage_directory' => env('REPORTS_DYNAMIC_EXCEL_STORAGE_DIRECTORY', 'reports/dynamic-json/excel/jobs'),
        ],
        'async' => [
            'payload_threshold_bytes' => env('REPORTS_DYNAMIC_EXCEL_ASYNC_PAYLOAD_THRESHOLD_BYTES', 524288),
            'row_threshold' => env('REPORTS_DYNAMIC_EXCEL_ASYNC_ROW_THRESHOLD', 10000),
            'cell_threshold' => env('REPORTS_DYNAMIC_EXCEL_ASYNC_CELL_THRESHOLD', 250000),
            'sheet_threshold' => env('REPORTS_DYNAMIC_EXCEL_ASYNC_SHEET_THRESHOLD', 3),
        ],
    ],
];
