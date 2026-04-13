<?php

namespace Tests\Feature\Reports;

use App\Services\Reports\PdfGenerator;
use Tests\TestCase;

class DynamicPdfEndpointsTest extends TestCase
{
    public function test_render_sync_with_simple_json_returns_pdf(): void
    {
        $generator = $this->fakePdfGenerator('%PDF-simulado-simple%');

        $this->app->instance(PdfGenerator::class, $generator);

        $response = $this->postJson('/api/reports/dynamic-json/render', [
            'document' => [
                'mode' => 'sync',
                'filename' => 'relatorio-dinamico.pdf',
                'title' => 'Relatorio Dinamico',
                'subtitle' => 'Resumo do cliente',
            ],
            'payload' => [
                'cliente' => [
                    'nome' => 'Empresa XPTO',
                    'ativo' => true,
                    'criado_em' => '2026-04-09',
                ],
                'itens' => ['A', 'B', 'C'],
            ],
        ]);

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $response->assertHeader('Content-Disposition', 'inline; filename="relatorio-dinamico.pdf"');
        $this->assertSame('%PDF-simulado-simple%', $response->getContent());

        $this->assertStringContainsString('Relatorio Dinamico', $generator->receivedHtml);
        $this->assertStringContainsString('Empresa XPTO', $generator->receivedHtml);
        $this->assertStringContainsString('Sim', $generator->receivedHtml);
        $this->assertStringContainsString('09/04/2026', $generator->receivedHtml);
    }

    public function test_render_sync_with_nested_json_renders_nested_sections_and_tables(): void
    {
        $generator = $this->fakePdfGenerator('%PDF-simulado-nested%');

        $this->app->instance(PdfGenerator::class, $generator);

        $response = $this->postJson('/api/reports/dynamic-json/render', [
            'document' => [
                'mode' => 'sync',
                'filename' => 'relatorio-aninhado.pdf',
                'title' => 'Relatorio Aninhado',
                'subtitle' => 'Estrutura completa',
            ],
            'payload' => [
                'empresa' => [
                    'nome' => 'Empresa XPTO',
                    'endereco' => [
                        'cidade' => 'Cuiaba',
                        'estado' => 'MT',
                    ],
                    'contatos' => [
                        ['nome' => 'Maria', 'cargo' => 'Financeiro'],
                        ['nome' => 'Joao', 'cargo' => 'Operacoes'],
                    ],
                    'tags' => ['vip', 'premium'],
                ],
            ],
        ]);

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertSame('%PDF-simulado-nested%', $response->getContent());

        $this->assertStringContainsString('Relatorio Aninhado', $generator->receivedHtml);
        $this->assertStringContainsString('Estrutura completa', $generator->receivedHtml);
        $this->assertStringContainsString('Empresa', $generator->receivedHtml);
        $this->assertStringContainsString('Cuiaba', $generator->receivedHtml);
        $this->assertStringContainsString('Maria', $generator->receivedHtml);
        $this->assertStringContainsString('Financeiro', $generator->receivedHtml);
        $this->assertStringContainsString('vip', $generator->receivedHtml);
    }

    public function test_render_sync_with_complex_nested_json_preserves_relevant_business_context(): void
    {
        $generator = $this->fakePdfGenerator('%PDF-simulado-complexo%');

        $this->app->instance(PdfGenerator::class, $generator);

        $response = $this->postJson('/api/reports/dynamic-json/render', [
            'document' => [
                'mode' => 'sync',
                'filename' => 'relatorio-faturas.pdf',
                'title' => 'Relatorio de Faturas',
                'subtitle' => 'Teste com payload real',
            ],
            'payload' => [
                'id_posto' => 4,
                'cpf_cnpj_posto' => '03357977000159',
                'razao_social' => 'AUTO POSTO ENTRE RIOS LTDA',
                'status_fat_posto' => 'E',
                'parcial' => false,
                'data_ult_pagamento' => null,
                'faturas' => [
                    [
                        'id_fat_posto' => 519486,
                        'data_fat_posto' => '2026-03-30',
                        'data_vencimento' => '2026-04-01',
                        'valor_pendente' => 50784.68,
                        'valor_total' => 50784.68,
                        'docs' => [
                            [
                                'id_transportadora' => 2221,
                                'razao_social' => 'BELLUNO LOGISTICA E TRANSPORTES LTDA',
                            ],
                            [
                                'id_transportadora' => 1541,
                                'razao_social' => 'TRANSPORTADORA RODOMASTER - CAMPO MOURAO',
                            ],
                        ],
                    ],
                ],
                'valor_total' => 50784.68,
                'valor_pendente' => 50784.68,
                'qtdTransportadoras' => 2,
            ],
        ]);

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertSame('%PDF-simulado-complexo%', $response->getContent());

        $this->assertStringContainsString('Relatorio de Faturas', $generator->receivedHtml);
        $this->assertStringContainsString('Teste com payload real', $generator->receivedHtml);
        $this->assertStringContainsString('AUTO POSTO ENTRE RIOS LTDA', $generator->receivedHtml);
        $this->assertStringContainsString('03357977000159', $generator->receivedHtml);
        $this->assertStringContainsString('519486', $generator->receivedHtml);
        $this->assertStringContainsString('BELLUNO LOGISTICA E TRANSPORTES LTDA', $generator->receivedHtml);
        $this->assertStringContainsString('TRANSPORTADORA RODOMASTER - CAMPO MOURAO', $generator->receivedHtml);
    }

    public function test_render_returns_validation_error_for_invalid_json_payload(): void
    {
        $response = $this->postJson('/api/reports/dynamic-json/render', [
            'document' => [
                'mode' => 'sync',
                'filename' => 'relatorio-invalido.pdf',
            ],
            'payload' => '{"cliente": {"nome": "Empresa XPTO",}',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['payload']);

        $this->assertSame(
            'O campo payload deve ser um JSON válido.',
            $response->json('errors.payload.0'),
        );
    }

    public function test_render_rejects_non_sync_mode_while_http_contract_is_sync_only(): void
    {
        $response = $this->postJson('/api/reports/dynamic-json/render', [
            'document' => [
                'mode' => 'async',
                'filename' => 'relatorio-invalido.pdf',
            ],
            'payload' => [
                'cliente' => [
                    'nome' => 'Empresa XPTO',
                ],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['document.mode']);

        $this->assertSame(
            'O modo do documento deve ser sync.',
            $response->json('errors')['document.mode'][0] ?? null,
        );
    }

    private function fakePdfGenerator(string $binary): FakePdfGenerator
    {
        return new FakePdfGenerator($binary);
    }

}

class FakePdfGenerator extends PdfGenerator
{
    public string $receivedHtml = '';

    public function __construct(
        private readonly string $binary,
    ) {}

    public function generate(string $html): string
    {
        $this->receivedHtml = $html;

        return $this->binary;
    }
}
