<?php

namespace Tests\Unit\Service\Reports;

use App\Services\Reports\Exceptions\JsonDocumentNormalizationException;
use App\Services\Reports\JsonDocumentNormalizer;
use PHPUnit\Framework\TestCase;

class JsonDocumentNormalizerTest extends TestCase
{
    public function test_normalize_classifies_associative_arrays_as_section(): void
    {
        $normalizer = new JsonDocumentNormalizer();

        $node = $normalizer->normalize([
            'cliente' => [
                'nome' => 'Empresa XPTO',
                'ativo' => true,
            ],
        ], [
            'title' => 'Resumo',
        ]);

        $this->assertSame('section', $node['type']);
        $this->assertSame('Resumo', $node['label']);
        $this->assertCount(1, $node['children']);
        $this->assertSame('section', $node['children'][0]['type']);
        $this->assertSame('cliente', $node['children'][0]['key']);
        $this->assertSame('Cliente', $node['children'][0]['label']);
        $this->assertSame('field', $node['children'][0]['children'][0]['type']);
        $this->assertSame('Empresa XPTO', $node['children'][0]['children'][0]['value']);
    }

    public function test_normalize_classifies_consistent_object_arrays_as_table(): void
    {
        $normalizer = new JsonDocumentNormalizer();

        $node = $normalizer->normalize([
            'usuarios' => [
                ['nome' => 'Maria', 'perfil' => 'Admin'],
                ['nome' => 'Joao', 'perfil' => 'Operador'],
            ],
        ]);

        $usuarios = $node['children'][0];

        $this->assertSame('table', $usuarios['type']);
        $this->assertSame(['nome', 'perfil'], $usuarios['meta']['columns']);
        $this->assertSame(2, $usuarios['meta']['row_count']);
        $this->assertCount(2, $usuarios['children']);
        $this->assertSame('section', $usuarios['children'][0]['type']);
        $this->assertSame('field', $usuarios['children'][0]['children'][0]['type']);
        $this->assertSame('Maria', $usuarios['children'][0]['children'][0]['value']);
    }

    public function test_normalize_classifies_primitive_arrays_as_list(): void
    {
        $normalizer = new JsonDocumentNormalizer();

        $node = $normalizer->normalize([
            'tags' => ['premium', 'vip', true],
        ]);

        $tags = $node['children'][0];

        $this->assertSame('list', $tags['type']);
        $this->assertSame(['premium', 'vip', true], $tags['value']);
        $this->assertCount(3, $tags['children']);
        $this->assertSame('field', $tags['children'][0]['type']);
        $this->assertSame('premium', $tags['children'][0]['value']);
    }

    public function test_normalize_classifies_mixed_arrays_as_section(): void
    {
        $normalizer = new JsonDocumentNormalizer();

        $node = $normalizer->normalize([
            'itens' => [
                ['nome' => 'Maria'],
                'valor avulso',
                123,
            ],
        ]);

        $itens = $node['children'][0];

        $this->assertSame('section', $itens['type']);
        $this->assertSame('mixed_array', $itens['meta']['classification']);
        $this->assertCount(3, $itens['children']);
    }

    public function test_normalize_classifies_null_and_empty_values_as_empty(): void
    {
        $normalizer = new JsonDocumentNormalizer();

        $node = $normalizer->normalize([
            'observacao' => null,
            'anexos' => [],
            'comentario' => '   ',
        ]);

        $this->assertSame('empty', $node['children'][0]['type']);
        $this->assertSame('null', $node['children'][0]['meta']['empty_kind']);
        $this->assertSame('empty', $node['children'][1]['type']);
        $this->assertSame('empty_array', $node['children'][1]['meta']['empty_kind']);
        $this->assertSame('empty', $node['children'][2]['type']);
        $this->assertSame('empty_string', $node['children'][2]['meta']['empty_kind']);
    }

    public function test_normalize_throws_when_depth_limit_is_exceeded(): void
    {
        $normalizer = new JsonDocumentNormalizer();

        $payload = [
            'nivel_1' => [
                'nivel_2' => [
                    'nivel_3' => [
                        'nivel_4' => 'valor',
                    ],
                ],
            ],
        ];

        $this->expectException(JsonDocumentNormalizationException::class);
        $this->expectExceptionMessage('Profundidade máxima excedida.');

        $normalizer->normalize($payload, ['max_depth' => 2]);
    }

    public function test_normalize_throws_when_node_limit_is_exceeded(): void
    {
        $normalizer = new JsonDocumentNormalizer();

        $payload = [
            'cliente' => [
                'nome' => 'Empresa XPTO',
                'ativo' => true,
            ],
            'fornecedor' => [
                'nome' => 'Fornecedor XPTO',
            ],
        ];

        $this->expectException(JsonDocumentNormalizationException::class);
        $this->expectExceptionMessage('Quantidade máxima de nós excedida.');

        $normalizer->normalize($payload, ['max_nodes' => 3]);
    }

    public function test_normalize_adds_document_metadata_and_formatted_values(): void
    {
        $normalizer = new JsonDocumentNormalizer();

        $node = $normalizer->normalize([
            'cliente' => [
                'nome' => 'Empresa XPTO',
                'ativo' => true,
                'fundacao' => '2026-04-09',
            ],
        ], [
            'title' => 'Documento Mestre',
        ]);

        $cliente = $node['children'][0];
        $ativo = $cliente['children'][1];
        $fundacao = $cliente['children'][2];

        $this->assertSame('Documento Mestre', $node['label']);
        $this->assertGreaterThanOrEqual(4, $node['meta']['total_nodes']);
        $this->assertSame(10, $node['meta']['max_depth_allowed']);
        $this->assertSame(10000, $node['meta']['max_nodes_allowed']);
        $this->assertSame('Sim', $ativo['meta']['formatted_value']);
        $this->assertSame('09/04/2026', $fundacao['meta']['formatted_value']);
    }

    public function test_normalize_builds_table_rows_with_normalized_cells(): void
    {
        $normalizer = new JsonDocumentNormalizer();

        $node = $normalizer->normalize([
            'usuarios' => [
                ['nome' => 'Maria', 'ativo' => true],
                ['nome' => 'Joao', 'ativo' => false],
            ],
        ]);

        $usuarios = $node['children'][0];
        $primeiraLinha = $usuarios['children'][0];
        $celulasPorChave = [];

        foreach ($primeiraLinha['children'] as $celula) {
            $celulasPorChave[$celula['key']] = $celula;
        }

        $this->assertSame('table', $usuarios['type']);
        $this->assertSame('consistent_object_array', $usuarios['meta']['classification']);
        $this->assertSame('table_row', $primeiraLinha['meta']['classification']);
        $this->assertSame('Sim', $celulasPorChave['ativo']['meta']['formatted_value']);
        $this->assertSame('Maria', $celulasPorChave['nome']['value']);
    }

    public function test_normalize_formats_dates_and_monetary_values_using_field_key(): void
    {
        $normalizer = new JsonDocumentNormalizer();

        $node = $normalizer->normalize([
            'data_entrega' => '2025-02-06',
            'valor_total' => 50784.68,
            'valor_pag' => '5400.00',
            'cpf_cnpj' => '11386841000103',
        ]);

        $childrenByKey = [];

        foreach ($node['children'] as $child) {
            $childrenByKey[$child['key']] = $child;
        }

        $this->assertSame('06/02/2025', $childrenByKey['data_entrega']['meta']['formatted_value']);
        $this->assertSame('50.784,68', $childrenByKey['valor_total']['meta']['formatted_value']);
        $this->assertSame('5.400,00', $childrenByKey['valor_pag']['meta']['formatted_value']);
        $this->assertSame('11386841000103', $childrenByKey['cpf_cnpj']['meta']['formatted_value']);
    }
}
