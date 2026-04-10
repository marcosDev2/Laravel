<?php

namespace Tests\Unit\Service\Reports;

use App\Services\Reports\ProjectionEstimator;
use PHPUnit\Framework\TestCase;

class ProjectionEstimatorTest extends TestCase
{
    public function test_estimate_promotes_to_async_when_thresholds_are_exceeded(): void
    {
        $estimator = new ProjectionEstimator();

        $payload = [
            'clientes' => array_fill(0, 15000, [
                'nome' => 'Empresa XPTO',
                'cidade' => 'Cuiaba',
            ]),
        ];

        $estimate = $estimator->estimate($payload);

        $this->assertTrue($estimate['should_queue']);
        $this->assertGreaterThan(10000, $estimate['estimated_rows']);
        $this->assertSame('explode', $estimate['recommended_strategy']);
    }

    public function test_estimate_recommends_multi_sheet_when_multiple_object_arrays_exist(): void
    {
        $estimator = new ProjectionEstimator();

        $estimate = $estimator->estimate([
            'empresa' => [
                'contatos' => [
                    ['nome' => 'Maria'],
                ],
                'contratos' => [
                    ['numero' => 'C-1'],
                ],
            ],
        ]);

        $this->assertSame('multi_sheet', $estimate['recommended_strategy']);
        $this->assertSame(3, $estimate['estimated_sheets']);
    }
}
