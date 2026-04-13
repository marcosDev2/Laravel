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

    public function test_estimate_keeps_small_payload_in_sync_path(): void
    {
        $estimator = new ProjectionEstimator();

        $estimate = $estimator->estimate([
            'cliente' => [
                'nome' => 'Empresa XPTO',
                'cidade' => 'Cuiaba',
            ],
        ]);

        $this->assertFalse($estimate['should_queue']);
        $this->assertSame('flatten', $estimate['recommended_strategy']);
        $this->assertSame(1, $estimate['estimated_rows']);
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

    public function test_estimate_recommends_explode_for_single_nested_collection(): void
    {
        $estimator = new ProjectionEstimator();

        $estimate = $estimator->estimate([
            'empresa' => [
                'nome' => 'Empresa XPTO',
                'contatos' => [
                    ['nome' => 'Maria'],
                    ['nome' => 'Joao'],
                ],
            ],
        ]);

        $this->assertSame('explode', $estimate['recommended_strategy']);
        $this->assertSame(['empresa.contatos'], $estimate['candidate_paths']);
        $this->assertSame(2, $estimate['estimated_rows']);
    }

    public function test_estimate_ignores_mixed_arrays_as_tableable_collections(): void
    {
        $estimator = new ProjectionEstimator();

        $estimate = $estimator->estimate([
            'eventos' => [
                ['tipo' => 'erro'],
                'manual',
            ],
        ]);

        $this->assertSame('flatten', $estimate['recommended_strategy']);
        $this->assertSame([], $estimate['candidate_paths']);
        $this->assertSame(1, $estimate['estimated_sheets']);
    }

    public function test_estimate_uses_explicit_explode_path_to_count_rows(): void
    {
        $estimator = new ProjectionEstimator();

        $estimate = $estimator->estimate([
            'clientes' => [
                [
                    'nome' => 'A',
                    'contratos' => [
                        ['numero' => '1'],
                        ['numero' => '2'],
                    ],
                ],
                [
                    'nome' => 'B',
                    'contratos' => [
                        ['numero' => '3'],
                    ],
                ],
            ],
        ], [
            'explode_paths' => ['clientes.contratos'],
        ]);

        $this->assertSame(3, $estimate['estimated_rows']);
    }

    public function test_estimate_preserves_explicit_strategy_when_it_differs_from_auto_recommendation(): void
    {
        $estimator = new ProjectionEstimator();

        $estimate = $estimator->estimate([
            'clientes' => [
                ['nome' => 'Maria'],
                ['nome' => 'Joao'],
            ],
        ], [
            'strategy' => 'flatten',
        ]);

        $this->assertSame('explode', $estimate['recommended_strategy']);
        $this->assertSame('flatten', $estimate['selected_strategy']);
    }

    public function test_estimate_counts_nested_columns_for_tableable_object_lists_in_non_flatten_modes(): void
    {
        $estimator = new ProjectionEstimator();

        $estimate = $estimator->estimate([
            'clientes' => [
                [
                    'nome' => 'Maria',
                    'endereco' => [
                        'cidade' => 'Cuiaba',
                        'estado' => 'MT',
                    ],
                ],
            ],
        ], [
            'strategy' => 'explode',
        ]);

        $this->assertGreaterThanOrEqual(3, $estimate['estimated_columns']);
    }
}
