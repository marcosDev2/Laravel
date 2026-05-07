<?php

namespace Tests\Feature\Auth;

use App\Models\Auth\MobileRegisterProfile;
use App\Models\Crm\DadoBancario;
use App\Models\Crm\Fisica;
use App\Models\Crm\Pessoa;
use App\Models\Crm\PessoaPix;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class MobileRegisterConsumeReleasedDocumentTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_motorista_can_consume_own_released_document(): void
    {
        if (! Schema::hasColumn('lancamento.lancamento_item', 'liberado')) {
            $this->markTestSkipped('Ambiente de teste sem a coluna lancamento.lancamento_item.liberado.');
        }

        Storage::fake(config('filesystems.default'));
        Carbon::setTestNow('2026-05-05 10:00:00');

        $user = $this->createMotoristaUserWithProfile('05519351112');
        $pix = $this->createPixKey($user->pessoa_uuid, 'cpf', '05519351112');
        $produtoUuid = $this->createProdutoFrete();
        $this->createParametroAppConsumoDefault($produtoUuid, '0.80', 10, 2, 'pix');
        $tipoSaldoUuid = $this->createTipoDocumento('SALDO', 'SD');
        $documento = $this->createReleasedDocument(
            motoristaPessoaUuid: $user->pessoa_uuid,
            motoristaCpf: '05519351112',
            produtoUuid: $produtoUuid,
            tipoDocumentoUuid: $tipoSaldoUuid,
            numeroDoc: 'CTE-CONSUMO',
            valor: '1500.00',
            dataLiberacao: '2026-05-04 00:00:00',
            liberado: true,
            lancamentoStatus: 'L',
            pesoChegada: '123.450',
        );

        $response = $this->actingAs($user, 'sanctum')
            ->post("/api/mobile-register-init/me/documentos-liberados/{$documento['lancamento_item_uuid']}/consumir", [
                'tipo_pagamento' => 'pix',
                'pix_uuid' => $pix->uuid,
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.sucesso', 'Cadastro realizado com sucesso!');

        $this->assertDatabaseHas('lancamento.operacoes', [
            'lancamento_item_uuid' => $documento['lancamento_item_uuid'],
            'valor_utilizado' => '1500.00',
            'valor_taxa_beneficiario' => '12.00',
            'taxa_percentual_snapshot' => '0.80',
            'beneficiario_uuid' => $user->pessoa_uuid,
        ]);

        $operacaoUuid = DB::table('lancamento.operacoes')
            ->where('lancamento_item_uuid', $documento['lancamento_item_uuid'])
            ->value('uuid');

        $this->assertIsString($operacaoUuid);
        $this->assertDatabaseHas('lancamento.operacao_pagamento', [
            'operacao_uuid' => $operacaoUuid,
            'tipo_pagamento' => 'pix',
            'pessoa_pix_uuid' => $pix->uuid,
            'pix_tipo_chave' => 'cpf',
            'pix_chave' => '05519351112',
            'favorecido_documento' => '05519351112',
        ]);

        $this->assertSame([], Storage::disk(config('filesystems.default'))->allFiles());
        $this->assertDatabaseCount('lancamento.lancamento_anexos', 0);
    }

    public function test_motorista_cannot_consume_document_from_another_motorista(): void
    {
        if (! Schema::hasColumn('lancamento.lancamento_item', 'liberado')) {
            $this->markTestSkipped('Ambiente de teste sem a coluna lancamento.lancamento_item.liberado.');
        }

        $user = $this->createMotoristaUserWithProfile('05519351112');
        $pix = $this->createPixKey($user->pessoa_uuid, 'email', 'motorista@example.com');
        $outroMotorista = $this->createMotoristaUserWithProfile('84539241026');
        $produtoUuid = $this->createProdutoFrete();
        $this->createParametroAppConsumoDefault($produtoUuid);
        $tipoAdiantamentoUuid = $this->createTipoDocumento('ADIANTAMENTO', 'AD');
        $documento = $this->createReleasedDocument(
            motoristaPessoaUuid: $outroMotorista->pessoa_uuid,
            motoristaCpf: '84539241026',
            produtoUuid: $produtoUuid,
            tipoDocumentoUuid: $tipoAdiantamentoUuid,
            numeroDoc: 'CTE-OUTRO',
            valor: '900.00',
            dataLiberacao: '2026-05-04 00:00:00',
            liberado: true,
            lancamentoStatus: 'L',
        );

        $response = $this->actingAs($user, 'sanctum')
            ->post("/api/mobile-register-init/me/documentos-liberados/{$documento['lancamento_item_uuid']}/consumir", [
                'tipo_pagamento' => 'pix',
                'pix_uuid' => $pix->uuid,
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['lancamento_item_uuid']);

        $this->assertDatabaseMissing('lancamento.operacoes', [
            'lancamento_item_uuid' => $documento['lancamento_item_uuid'],
        ]);
    }

    public function test_motorista_cannot_consume_using_pix_key_from_another_partner(): void
    {
        if (! Schema::hasColumn('lancamento.lancamento_item', 'liberado')) {
            $this->markTestSkipped('Ambiente de teste sem a coluna lancamento.lancamento_item.liberado.');
        }

        $user = $this->createMotoristaUserWithProfile('05519351112');
        $outroParceiro = $this->createMotoristaUserWithProfile('84539241026');
        $pixDoOutro = $this->createPixKey($outroParceiro->pessoa_uuid, 'telefone', '65999991111');
        $produtoUuid = $this->createProdutoFrete();
        $this->createParametroAppConsumoDefault($produtoUuid);
        $tipoAdiantamentoUuid = $this->createTipoDocumento('ADIANTAMENTO', 'AD');
        $documento = $this->createReleasedDocument(
            motoristaPessoaUuid: $user->pessoa_uuid,
            motoristaCpf: '05519351112',
            produtoUuid: $produtoUuid,
            tipoDocumentoUuid: $tipoAdiantamentoUuid,
            numeroDoc: 'CTE-PIX-OUTRO',
            valor: '900.00',
            dataLiberacao: '2026-05-04 00:00:00',
            liberado: true,
            lancamentoStatus: 'L',
        );

        $response = $this->actingAs($user, 'sanctum')
            ->post("/api/mobile-register-init/me/documentos-liberados/{$documento['lancamento_item_uuid']}/consumir", [
                'tipo_pagamento' => 'pix',
                'pix_uuid' => $pixDoOutro->uuid,
                'valor_consumo' => '900.00',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['pix_uuid']);

        $this->assertDatabaseMissing('lancamento.operacoes', [
            'lancamento_item_uuid' => $documento['lancamento_item_uuid'],
        ]);
    }

    public function test_motorista_can_consume_own_released_document_with_bank_account(): void
    {
        if (! Schema::hasColumn('lancamento.lancamento_item', 'liberado')) {
            $this->markTestSkipped('Ambiente de teste sem a coluna lancamento.lancamento_item.liberado.');
        }

        Carbon::setTestNow('2026-05-05 10:00:00');

        $user = $this->createMotoristaUserWithProfile('05519351112');
        $conta = $this->createBankAccount($user->pessoa_uuid);
        $produtoUuid = $this->createProdutoFrete();
        $this->createParametroAppConsumoDefault($produtoUuid, '0.80', 10, 2, 'deposito_conta');
        $tipoAdiantamentoUuid = $this->createTipoDocumento('ADIANTAMENTO', 'AD');
        $documento = $this->createReleasedDocument(
            motoristaPessoaUuid: $user->pessoa_uuid,
            motoristaCpf: '05519351112',
            produtoUuid: $produtoUuid,
            tipoDocumentoUuid: $tipoAdiantamentoUuid,
            numeroDoc: 'CTE-CONTA',
            valor: '700.00',
            dataLiberacao: '2026-05-04 00:00:00',
            liberado: true,
            lancamentoStatus: 'L',
        );

        $response = $this->actingAs($user, 'sanctum')
            ->post("/api/mobile-register-init/me/documentos-liberados/{$documento['lancamento_item_uuid']}/consumir", [
                'tipo_pagamento' => 'deposito_conta',
                'dado_bancario_uuid' => $conta->uuid,
                'valor_consumo' => '700.00',
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.sucesso', 'Cadastro realizado com sucesso!');

        $operacaoUuid = DB::table('lancamento.operacoes')
            ->where('lancamento_item_uuid', $documento['lancamento_item_uuid'])
            ->value('uuid');

        $this->assertIsString($operacaoUuid);
        $this->assertDatabaseHas('lancamento.operacao_pagamento', [
            'operacao_uuid' => $operacaoUuid,
            'tipo_pagamento' => 'deposito_conta',
            'dado_bancario_uuid' => $conta->uuid,
            'banco_uuid' => $conta->banco_uuid,
            'agencia' => $conta->agencia,
            'conta' => $conta->conta,
            'tipo_conta' => $conta->tipo_conta,
            'favorecido_documento' => '05519351112',
        ]);
    }

    public function test_motorista_cannot_consume_using_bank_account_from_another_partner(): void
    {
        if (! Schema::hasColumn('lancamento.lancamento_item', 'liberado')) {
            $this->markTestSkipped('Ambiente de teste sem a coluna lancamento.lancamento_item.liberado.');
        }

        $user = $this->createMotoristaUserWithProfile('05519351112');
        $outroParceiro = $this->createMotoristaUserWithProfile('84539241026');
        $contaDoOutro = $this->createBankAccount($outroParceiro->pessoa_uuid);
        $produtoUuid = $this->createProdutoFrete();
        $this->createParametroAppConsumoDefault($produtoUuid);
        $tipoAdiantamentoUuid = $this->createTipoDocumento('ADIANTAMENTO', 'AD');
        $documento = $this->createReleasedDocument(
            motoristaPessoaUuid: $user->pessoa_uuid,
            motoristaCpf: '05519351112',
            produtoUuid: $produtoUuid,
            tipoDocumentoUuid: $tipoAdiantamentoUuid,
            numeroDoc: 'CTE-CONTA-OUTRO',
            valor: '900.00',
            dataLiberacao: '2026-05-04 00:00:00',
            liberado: true,
            lancamentoStatus: 'L',
        );

        $response = $this->actingAs($user, 'sanctum')
            ->post("/api/mobile-register-init/me/documentos-liberados/{$documento['lancamento_item_uuid']}/consumir", [
                'tipo_pagamento' => 'deposito_conta',
                'dado_bancario_uuid' => $contaDoOutro->uuid,
                'valor_consumo' => '900.00',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['dado_bancario_uuid']);

        $this->assertDatabaseMissing('lancamento.operacoes', [
            'lancamento_item_uuid' => $documento['lancamento_item_uuid'],
        ]);
    }

    public function test_motorista_cannot_consume_when_max_total_limit_is_reached(): void
    {
        if (! Schema::hasColumn('lancamento.lancamento_item', 'liberado')) {
            $this->markTestSkipped('Ambiente de teste sem a coluna lancamento.lancamento_item.liberado.');
        }

        Carbon::setTestNow('2026-05-05 10:00:00');

        $user = $this->createMotoristaUserWithProfile('05519351112');
        $pix = $this->createPixKey($user->pessoa_uuid, 'cpf', '05519351112');
        $produtoUuid = $this->createProdutoFrete();
        $this->createParametroAppConsumoDefault($produtoUuid, '0.80', 1, 5, 'pix');
        $tipoUuid = $this->createTipoDocumento('ADIANTAMENTO', 'AD');

        $primeiroDocumento = $this->createReleasedDocument(
            motoristaPessoaUuid: $user->pessoa_uuid,
            motoristaCpf: '05519351112',
            produtoUuid: $produtoUuid,
            tipoDocumentoUuid: $tipoUuid,
            numeroDoc: 'CTE-LIMITE-1',
            valor: '500.00',
            dataLiberacao: '2026-05-04 00:00:00',
            liberado: true,
            lancamentoStatus: 'L',
        );

        $this->actingAs($user, 'sanctum')
            ->post("/api/mobile-register-init/me/documentos-liberados/{$primeiroDocumento['lancamento_item_uuid']}/consumir", [
                'tipo_pagamento' => 'pix',
                'pix_uuid' => $pix->uuid,
                'valor_consumo' => '500.00',
            ])
            ->assertCreated();

        $segundoDocumento = $this->createReleasedDocument(
            motoristaPessoaUuid: $user->pessoa_uuid,
            motoristaCpf: '05519351112',
            produtoUuid: $produtoUuid,
            tipoDocumentoUuid: $tipoUuid,
            numeroDoc: 'CTE-LIMITE-2',
            valor: '600.00',
            dataLiberacao: '2026-05-04 00:00:00',
            liberado: true,
            lancamentoStatus: 'L',
        );

        $this->actingAs($user, 'sanctum')
            ->post("/api/mobile-register-init/me/documentos-liberados/{$segundoDocumento['lancamento_item_uuid']}/consumir", [
                'tipo_pagamento' => 'pix',
                'pix_uuid' => $pix->uuid,
                'valor_consumo' => '600.00',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['lancamento_item_uuid']);
    }

    public function test_motorista_cannot_consume_when_max_daily_limit_is_reached(): void
    {
        if (! Schema::hasColumn('lancamento.lancamento_item', 'liberado')) {
            $this->markTestSkipped('Ambiente de teste sem a coluna lancamento.lancamento_item.liberado.');
        }

        Carbon::setTestNow('2026-05-05 10:00:00');

        $user = $this->createMotoristaUserWithProfile('05519351112');
        $pix = $this->createPixKey($user->pessoa_uuid, 'cpf', '05519351112');
        $produtoUuid = $this->createProdutoFrete();
        $this->createParametroAppConsumoDefault($produtoUuid, '0.80', 10, 1, 'pix');
        $tipoUuid = $this->createTipoDocumento('ADIANTAMENTO', 'AD');

        $primeiroDocumento = $this->createReleasedDocument(
            motoristaPessoaUuid: $user->pessoa_uuid,
            motoristaCpf: '05519351112',
            produtoUuid: $produtoUuid,
            tipoDocumentoUuid: $tipoUuid,
            numeroDoc: 'CTE-DIA-1',
            valor: '500.00',
            dataLiberacao: '2026-05-04 00:00:00',
            liberado: true,
            lancamentoStatus: 'L',
        );

        $this->actingAs($user, 'sanctum')
            ->post("/api/mobile-register-init/me/documentos-liberados/{$primeiroDocumento['lancamento_item_uuid']}/consumir", [
                'tipo_pagamento' => 'pix',
                'pix_uuid' => $pix->uuid,
                'valor_consumo' => '500.00',
            ])
            ->assertCreated();

        $segundoDocumento = $this->createReleasedDocument(
            motoristaPessoaUuid: $user->pessoa_uuid,
            motoristaCpf: '05519351112',
            produtoUuid: $produtoUuid,
            tipoDocumentoUuid: $tipoUuid,
            numeroDoc: 'CTE-DIA-2',
            valor: '600.00',
            dataLiberacao: '2026-05-04 00:00:00',
            liberado: true,
            lancamentoStatus: 'L',
        );

        $this->actingAs($user, 'sanctum')
            ->post("/api/mobile-register-init/me/documentos-liberados/{$segundoDocumento['lancamento_item_uuid']}/consumir", [
                'tipo_pagamento' => 'pix',
                'pix_uuid' => $pix->uuid,
                'valor_consumo' => '600.00',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['lancamento_item_uuid']);
    }

    public function test_motorista_cannot_consume_second_product_when_global_daily_limit_is_reached(): void
    {
        if (! Schema::hasColumn('lancamento.lancamento_item', 'liberado')) {
            $this->markTestSkipped('Ambiente de teste sem a coluna lancamento.lancamento_item.liberado.');
        }

        Carbon::setTestNow('2026-05-05 10:00:00');

        $user = $this->createMotoristaUserWithProfile('05519351112');
        $pix = $this->createPixKey($user->pessoa_uuid, 'cpf', '05519351112');
        $produtoAUuid = $this->createProdutoFrete();
        $produtoBUuid = $this->createProdutoFrete();
        $this->createParametroAppConsumoDefault($produtoAUuid, '0.80', 10, 1, 'pix');
        $this->createParametroAppConsumoDefault($produtoBUuid, '0.90', 10, 1, 'pix');
        $tipoUuid = $this->createTipoDocumento('ADIANTAMENTO', 'AD');

        $primeiroDocumento = $this->createReleasedDocument(
            motoristaPessoaUuid: $user->pessoa_uuid,
            motoristaCpf: '05519351112',
            produtoUuid: $produtoAUuid,
            tipoDocumentoUuid: $tipoUuid,
            numeroDoc: 'CTE-DIA-GLOBAL-1',
            valor: '500.00',
            dataLiberacao: '2026-05-04 00:00:00',
            liberado: true,
            lancamentoStatus: 'L',
        );

        $this->actingAs($user, 'sanctum')
            ->post("/api/mobile-register-init/me/documentos-liberados/{$primeiroDocumento['lancamento_item_uuid']}/consumir", [
                'tipo_pagamento' => 'pix',
                'pix_uuid' => $pix->uuid,
                'valor_consumo' => '500.00',
            ])
            ->assertCreated();

        $segundoDocumento = $this->createReleasedDocument(
            motoristaPessoaUuid: $user->pessoa_uuid,
            motoristaCpf: '05519351112',
            produtoUuid: $produtoBUuid,
            tipoDocumentoUuid: $tipoUuid,
            numeroDoc: 'CTE-DIA-GLOBAL-2',
            valor: '600.00',
            dataLiberacao: '2026-05-04 00:00:00',
            liberado: true,
            lancamentoStatus: 'L',
        );

        $this->actingAs($user, 'sanctum')
            ->post("/api/mobile-register-init/me/documentos-liberados/{$segundoDocumento['lancamento_item_uuid']}/consumir", [
                'tipo_pagamento' => 'pix',
                'pix_uuid' => $pix->uuid,
                'valor_consumo' => '600.00',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['lancamento_item_uuid']);
    }

    public function test_motorista_can_consume_saldo_document_using_peso_chegada_from_release(): void
    {
        if (! Schema::hasColumn('lancamento.lancamento_item', 'liberado')) {
            $this->markTestSkipped('Ambiente de teste sem a coluna lancamento.lancamento_item.liberado.');
        }

        Carbon::setTestNow('2026-05-05 10:00:00');

        $user = $this->createMotoristaUserWithProfile('05519351112');
        $pix = $this->createPixKey($user->pessoa_uuid, 'cpf', '05519351112');
        $produtoUuid = $this->createProdutoFrete();
        $this->createParametroAppConsumoDefault($produtoUuid, '0.80', 10, 2, 'pix');
        $tipoSaldoUuid = $this->createTipoDocumento('SALDO', 'SD');
        $documento = $this->createReleasedDocument(
            motoristaPessoaUuid: $user->pessoa_uuid,
            motoristaCpf: '05519351112',
            produtoUuid: $produtoUuid,
            tipoDocumentoUuid: $tipoSaldoUuid,
            numeroDoc: 'CTE-SALDO-PESO',
            valor: '1500.00',
            dataLiberacao: '2026-05-04 00:00:00',
            liberado: true,
            lancamentoStatus: 'L',
            pesoChegada: '321.123',
        );

        $response = $this->actingAs($user, 'sanctum')
            ->post("/api/mobile-register-init/me/documentos-liberados/{$documento['lancamento_item_uuid']}/consumir", [
                'tipo_pagamento' => 'pix',
                'pix_uuid' => $pix->uuid,
            ]);

        $response->assertCreated();

        $this->assertDatabaseHas('lancamento.lancamento_item', [
            'uuid' => $documento['lancamento_item_uuid'],
            'peso_chegada' => '321.123',
        ]);
    }

    public function test_motorista_cannot_send_peso_chegada_in_mobile_consumption(): void
    {
        if (! Schema::hasColumn('lancamento.lancamento_item', 'liberado')) {
            $this->markTestSkipped('Ambiente de teste sem a coluna lancamento.lancamento_item.liberado.');
        }

        Carbon::setTestNow('2026-05-05 10:00:00');

        $user = $this->createMotoristaUserWithProfile('05519351112');
        $pix = $this->createPixKey($user->pessoa_uuid, 'cpf', '05519351112');
        $produtoUuid = $this->createProdutoFrete();
        $this->createParametroAppConsumoDefault($produtoUuid, '0.80', 10, 2, 'pix');
        $tipoSaldoUuid = $this->createTipoDocumento('SALDO', 'SD');
        $documento = $this->createReleasedDocument(
            motoristaPessoaUuid: $user->pessoa_uuid,
            motoristaCpf: '05519351112',
            produtoUuid: $produtoUuid,
            tipoDocumentoUuid: $tipoSaldoUuid,
            numeroDoc: 'CTE-SALDO-CAMPO-PESO',
            valor: '1500.00',
            dataLiberacao: '2026-05-04 00:00:00',
            liberado: true,
            lancamentoStatus: 'L',
            pesoChegada: '321.123',
        );

        $this->actingAs($user, 'sanctum')
            ->post("/api/mobile-register-init/me/documentos-liberados/{$documento['lancamento_item_uuid']}/consumir", [
                'tipo_pagamento' => 'pix',
                'pix_uuid' => $pix->uuid,
                'peso_chegada' => '999.999',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['peso_chegada']);
    }

    public function test_motorista_must_inform_valor_consumo_when_consuming_adiantamento(): void
    {
        if (! Schema::hasColumn('lancamento.lancamento_item', 'liberado')) {
            $this->markTestSkipped('Ambiente de teste sem a coluna lancamento.lancamento_item.liberado.');
        }

        Carbon::setTestNow('2026-05-05 10:00:00');

        $user = $this->createMotoristaUserWithProfile('05519351112');
        $pix = $this->createPixKey($user->pessoa_uuid, 'cpf', '05519351112');
        $produtoUuid = $this->createProdutoFrete();
        $this->createParametroAppConsumoDefault($produtoUuid, '0.80', 10, 2, 'pix');
        $tipoAdiantamentoUuid = $this->createTipoDocumento('ADIANTAMENTO', 'AD');
        $documento = $this->createReleasedDocument(
            motoristaPessoaUuid: $user->pessoa_uuid,
            motoristaCpf: '05519351112',
            produtoUuid: $produtoUuid,
            tipoDocumentoUuid: $tipoAdiantamentoUuid,
            numeroDoc: 'CTE-ADIANTAMENTO-VALOR',
            valor: '900.00',
            dataLiberacao: '2026-05-04 00:00:00',
            liberado: true,
            lancamentoStatus: 'L',
        );

        $this->actingAs($user, 'sanctum')
            ->post("/api/mobile-register-init/me/documentos-liberados/{$documento['lancamento_item_uuid']}/consumir", [
                'tipo_pagamento' => 'pix',
                'pix_uuid' => $pix->uuid,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['valor_consumo']);
    }

    public function test_motorista_can_consume_adiantamento_partially(): void
    {
        if (! Schema::hasColumn('lancamento.lancamento_item', 'liberado')) {
            $this->markTestSkipped('Ambiente de teste sem a coluna lancamento.lancamento_item.liberado.');
        }

        Carbon::setTestNow('2026-05-05 10:00:00');

        $user = $this->createMotoristaUserWithProfile('05519351112');
        $pix = $this->createPixKey($user->pessoa_uuid, 'cpf', '05519351112');
        $produtoUuid = $this->createProdutoFrete();
        $this->createParametroAppConsumoDefault($produtoUuid, '0.80', 10, 2, 'pix');
        $tipoAdiantamentoUuid = $this->createTipoDocumento('ADIANTAMENTO', 'AD');
        $documento = $this->createReleasedDocument(
            motoristaPessoaUuid: $user->pessoa_uuid,
            motoristaCpf: '05519351112',
            produtoUuid: $produtoUuid,
            tipoDocumentoUuid: $tipoAdiantamentoUuid,
            numeroDoc: 'CTE-ADIANTAMENTO-PARCIAL',
            valor: '900.00',
            dataLiberacao: '2026-05-04 00:00:00',
            liberado: true,
            lancamentoStatus: 'L',
        );

        $response = $this->actingAs($user, 'sanctum')
            ->post("/api/mobile-register-init/me/documentos-liberados/{$documento['lancamento_item_uuid']}/consumir", [
                'tipo_pagamento' => 'pix',
                'pix_uuid' => $pix->uuid,
                'valor_consumo' => '300.25',
            ]);

        $response->assertCreated();

        $this->assertDatabaseHas('lancamento.operacoes', [
            'lancamento_item_uuid' => $documento['lancamento_item_uuid'],
            'valor_utilizado' => '300.25',
            'valor_taxa_beneficiario' => '2.40',
        ]);

        $this->assertDatabaseHas('lancamento.lancamento_item', [
            'uuid' => $documento['lancamento_item_uuid'],
            'saldo_residual' => '599.75',
            'lancamento_beneficiario_status' => 'P',
        ]);
    }

    public function test_show_consumption_parameters_returns_user_rate_daily_limit_and_current_count(): void
    {
        if (! Schema::hasColumn('lancamento.lancamento_item', 'liberado')) {
            $this->markTestSkipped('Ambiente de teste sem a coluna lancamento.lancamento_item.liberado.');
        }

        Carbon::setTestNow('2026-05-05 10:00:00');

        $user = $this->createMotoristaUserWithProfile('05519351112');
        $pix = $this->createPixKey($user->pessoa_uuid, 'cpf', '05519351112');
        $produtoUuid = $this->createProdutoFrete();
        $this->createParametroAppConsumoDefault($produtoUuid, '0.80', 10, 2, 'pix');
        $tipoAdiantamentoUuid = $this->createTipoDocumento('ADIANTAMENTO', 'AD');

        $primeiroDocumento = $this->createReleasedDocument(
            motoristaPessoaUuid: $user->pessoa_uuid,
            motoristaCpf: '05519351112',
            produtoUuid: $produtoUuid,
            tipoDocumentoUuid: $tipoAdiantamentoUuid,
            numeroDoc: 'CTE-PARAM-1',
            valor: '900.00',
            dataLiberacao: '2026-05-04 00:00:00',
            liberado: true,
            lancamentoStatus: 'L',
        );

        $this->actingAs($user, 'sanctum')
            ->post("/api/mobile-register-init/me/documentos-liberados/{$primeiroDocumento['lancamento_item_uuid']}/consumir", [
                'tipo_pagamento' => 'pix',
                'pix_uuid' => $pix->uuid,
                'valor_consumo' => '200.00',
            ])
            ->assertCreated();

        $segundoDocumento = $this->createReleasedDocument(
            motoristaPessoaUuid: $user->pessoa_uuid,
            motoristaCpf: '05519351112',
            produtoUuid: $produtoUuid,
            tipoDocumentoUuid: $tipoAdiantamentoUuid,
            numeroDoc: 'CTE-PARAM-2',
            valor: '40000.00',
            dataLiberacao: '2026-05-04 00:00:00',
            liberado: true,
            lancamentoStatus: 'L',
        );

        $this->actingAs($user, 'sanctum')
            ->getJson("/api/mobile-register-init/me/documentos-liberados/{$segundoDocumento['lancamento_item_uuid']}/parametros-consumo")
            ->assertOk()
            ->assertJsonPath('data.taxa', '0.80')
            ->assertJsonPath('data.qtd_maxima_solicitacoes_dia', 2)
            ->assertJsonPath('data.qtd_solicitacoes_realizadas_hoje', 1)
            ->assertJsonPath('data.valor_maximo_por_solicitacao', '35000.00');
    }

    public function test_show_my_consumption_daily_limit_returns_limit_and_current_count(): void
    {
        Carbon::setTestNow('2026-05-05 10:00:00');

        $user = $this->createMotoristaUserWithProfile('05519351112');
        $pix = $this->createPixKey($user->pessoa_uuid, 'cpf', '05519351112');
        $produtoUuid = $this->createProdutoFrete();
        $this->createParametroAppConsumoDefault($produtoUuid, '0.80', 10, 2, 'pix');
        $tipoAdiantamentoUuid = $this->createTipoDocumento('ADIANTAMENTO', 'AD');
        $documento = $this->createReleasedDocument(
            motoristaPessoaUuid: $user->pessoa_uuid,
            motoristaCpf: '05519351112',
            produtoUuid: $produtoUuid,
            tipoDocumentoUuid: $tipoAdiantamentoUuid,
            numeroDoc: 'CTE-MAX-CONSUMO-DIA',
            valor: '900.00',
            dataLiberacao: '2026-05-04 00:00:00',
            liberado: true,
            lancamentoStatus: 'L',
        );

        $this->actingAs($user, 'sanctum')
            ->post("/api/mobile-register-init/me/documentos-liberados/{$documento['lancamento_item_uuid']}/consumir", [
                'tipo_pagamento' => 'pix',
                'pix_uuid' => $pix->uuid,
                'valor_consumo' => '200.00',
            ])
            ->assertCreated();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/mobile-register-init/me/max-consumo-dia')
            ->assertOk()
            ->assertJsonPath('data.max_consumos_dia', 2)
            ->assertJsonPath('data.qtd_solicitacoes_realizadas_hoje', 1)
            ->assertJsonMissingPath('data.taxa')
            ->assertJsonMissingPath('data.valor_maximo_por_solicitacao');
    }

    private function createMotoristaUserWithProfile(string $cpf): User
    {
        $pessoa = Pessoa::create([
            'uuid' => (string) Str::uuid(),
            'internacional' => false,
            'ruc' => null,
            'cpf_cnpj' => $cpf,
            'pf_pj' => 'PF',
            'nome' => 'Motorista '.Str::upper(Str::random(6)),
            'cliente' => false,
            'fornecedor' => false,
            'frota' => false,
            'motorista' => true,
            'transportadora' => false,
            'posto' => false,
            'prospect' => false,
            'socio' => false,
            'empresa' => false,
            'ativo' => true,
        ]);

        Fisica::create([
            'uuid' => (string) Str::uuid(),
            'pessoa_uuid' => $pessoa->uuid,
        ]);

        DB::table('crm.motorista')->insert([
            'uuid' => (string) Str::uuid(),
            'pessoa_uuid' => $pessoa->uuid,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $user = User::create([
            'uuid' => (string) Str::uuid(),
            'pessoa_uuid' => $pessoa->uuid,
            'email' => sprintf('motorista.%s@example.com', Str::lower(Str::random(8))),
            'nome' => $pessoa->nome,
            'cpf' => $cpf,
            'senha' => 'Senha@123',
            'ativo' => true,
        ]);

        MobileRegisterProfile::create([
            'uuid' => (string) Str::uuid(),
            'user_uuid' => $user->uuid,
            'pessoa_uuid' => $pessoa->uuid,
            'tipo_pessoa' => 'PF',
            'status' => 'A',
            'push_token_updated_at' => now(),
        ]);

        return $user->fresh();
    }

    private function createPixKey(string $pessoaUuid, string $tipoChave, string $chave, bool $ativo = true): PessoaPix
    {
        return PessoaPix::create([
            'uuid' => (string) Str::uuid(),
            'pessoa_uuid' => $pessoaUuid,
            'tipo_chave' => $tipoChave,
            'chave' => $chave,
            'ativo' => $ativo,
            'principal' => false,
            'observacao' => 'Recebimento app',
        ]);
    }

    private function createBankAccount(string $pessoaUuid, bool $ativo = true): DadoBancario
    {
        $bancoUuid = (string) Str::uuid();

        DB::table('crm.banco')->insert([
            'uuid' => $bancoUuid,
            'codigo' => str_pad((string) random_int(1, 999), 3, '0', STR_PAD_LEFT),
            'nome' => 'Banco Teste '.Str::upper(Str::random(4)),
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return DadoBancario::create([
            'uuid' => (string) Str::uuid(),
            'pessoa_uuid' => $pessoaUuid,
            'banco_uuid' => $bancoUuid,
            'agencia' => '1234',
            'conta' => '56789-0',
            'tipo_conta' => 'corrente',
            'principal' => false,
            'ativo' => $ativo,
        ]);
    }

    /**
     * @return array{lancamento_uuid:string,lancamento_item_uuid:string}
     */
    private function createReleasedDocument(
        ?string $motoristaPessoaUuid,
        ?string $motoristaCpf,
        string $produtoUuid,
        string $tipoDocumentoUuid,
        string $numeroDoc,
        string $valor,
        string $dataLiberacao,
        bool $liberado,
        string $lancamentoStatus,
        ?string $pesoChegada = null,
    ): array {
        $lancamentoUuid = (string) Str::uuid();
        $lancamentoItemUuid = (string) Str::uuid();
        $empresaUuid = $this->createEmpresaUuid();
        $transportadoraPessoaUuid = $this->createTransportadoraPessoaUuid();

        DB::table('lancamento.lancamento')->insert([
            'uuid' => $lancamentoUuid,
            'numero_doc' => $numeroDoc,
            'produto_uuid' => $produtoUuid,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('lancamento.lancamento_item')->insert([
            'uuid' => $lancamentoItemUuid,
            'valor' => $valor,
            'data' => $dataLiberacao,
            'peso_chegada' => $pesoChegada,
            'lancamento_beneficiario_status' => 'D',
            'lancamento_status' => $lancamentoStatus,
            'saldo_residual' => 0,
            'conferido' => false,
            'valor_taxa_posto_transp' => 0,
            'valor_taxa_transportadora' => 0,
            'cnpj_cpf_beneficiario' => $motoristaCpf ?? '00000000000',
            'token' => (string) Str::uuid(),
            'motivo_reprovacao_uuid' => null,
            'tipo_documento_uuid' => $tipoDocumentoUuid,
            'liberado' => $liberado,
            'complemento_uuid' => null,
            'empresa_uuid' => $empresaUuid,
            'transportadora_uuid' => $transportadoraPessoaUuid,
            'faturado_transportadora' => false,
            'fatura_transportadora_uuid' => null,
            'lancamento_uuid' => $lancamentoUuid,
            'data_aprovacao' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('lancamento.lancamento_detalhado_motorista')->insert([
            'lancamento_uuid' => $lancamentoUuid,
            'motorista_pessoa_uuid' => $motoristaPessoaUuid,
            'cpf' => $motoristaCpf,
            'nome' => 'Motorista Teste',
            'celular' => '65999991111',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [
            'lancamento_uuid' => $lancamentoUuid,
            'lancamento_item_uuid' => $lancamentoItemUuid,
        ];
    }

    private function createTipoDocumento(string $nome, string $sigla): string
    {
        $uuid = (string) Str::uuid();

        DB::table('faturamento.tipo_documento')->insert([
            'uuid' => $uuid,
            'nome' => $nome,
            'sigla' => $sigla,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $uuid;
    }

    private function createProdutoFrete(): string
    {
        $uuid = (string) Str::uuid();

        DB::table('comercial.produto_servicos')->insert([
            'uuid' => $uuid,
            'nome' => 'FRETE MOBILE '.Str::upper(Str::random(6)),
            'codigo' => 'FRETE',
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $uuid;
    }

    private function createParametroAppConsumoDefault(
        string $produtoUuid,
        string $taxa = '0.80',
        ?int $maxConsumosTotal = 10,
        ?int $maxConsumosDia = 2,
        ?string $tipoPagamentoDefault = 'pix',
    ): string {
        $uuid = (string) Str::uuid();

        DB::table('faturamento.parametro_app_consumo_default')->insert([
            'uuid' => $uuid,
            'tipo_parceiro' => 'motorista',
            'produto_servicos_uuid' => $produtoUuid,
            'taxa' => $taxa,
            'max_consumos_total' => $maxConsumosTotal,
            'tipo_pagamento_default' => $tipoPagamentoDefault,
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($maxConsumosDia !== null) {
            DB::table('faturamento.parametro_app_consumo_limite_diario_default')
                ->updateOrInsert(
                    ['tipo_parceiro' => 'motorista', 'ativo' => true],
                    [
                        'uuid' => (string) Str::uuid(),
                        'max_consumos_dia' => $maxConsumosDia,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
        }

        return $uuid;
    }

    private function createEmpresaUuid(): string
    {
        $pessoaUuid = (string) Str::uuid();
        $empresaUuid = (string) Str::uuid();

        DB::table('crm.pessoa')->insert([
            'uuid' => $pessoaUuid,
            'internacional' => false,
            'ruc' => null,
            'cpf_cnpj' => str_pad((string) random_int(1, 99999999999), 11, '0', STR_PAD_LEFT),
            'pf_pj' => 'PJ',
            'nome' => 'EMPRESA TESTE '.Str::upper(Str::random(6)),
            'cliente' => false,
            'fornecedor' => false,
            'frota' => false,
            'motorista' => false,
            'transportadora' => false,
            'posto' => false,
            'prospect' => false,
            'socio' => false,
            'empresa' => true,
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
            'deleted_at' => null,
        ]);

        DB::table('crm.empresa')->insert([
            'uuid' => $empresaUuid,
            'pessoa_uuid' => $pessoaUuid,
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
            'deleted_at' => null,
        ]);

        return $empresaUuid;
    }

    private function createTransportadoraPessoaUuid(): string
    {
        $pessoaUuid = (string) Str::uuid();

        DB::table('crm.pessoa')->insert([
            'uuid' => $pessoaUuid,
            'internacional' => false,
            'ruc' => null,
            'cpf_cnpj' => str_pad((string) random_int(1, 99999999999999), 14, '0', STR_PAD_LEFT),
            'pf_pj' => 'PJ',
            'nome' => 'TRANSPORTADORA TESTE '.Str::upper(Str::random(6)),
            'cliente' => false,
            'fornecedor' => false,
            'frota' => false,
            'motorista' => false,
            'transportadora' => true,
            'posto' => false,
            'prospect' => false,
            'socio' => false,
            'empresa' => false,
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
            'deleted_at' => null,
        ]);

        DB::table('crm.transportadora')->insert([
            'uuid' => (string) Str::uuid(),
            'pessoa_uuid' => $pessoaUuid,
            'rntrc' => str_pad((string) random_int(1, 99999999), 8, '0', STR_PAD_LEFT),
            'separar_fatura' => false,
            'enviar_protocolo' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $pessoaUuid;
    }
}
