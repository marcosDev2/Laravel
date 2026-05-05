<?php

namespace Tests\Feature\Auth;

use App\Models\Auth\MobileRegisterProfile;
use App\Models\Crm\DadoBancario;
use App\Models\Crm\Fisica;
use App\Models\Crm\Pessoa;
use App\Models\Crm\PessoaPix;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class MobileRegisterConsumeReleasedDocumentTest extends TestCase
{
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
        );

        $response = $this->actingAs($user, 'sanctum')
            ->post("/api/mobile-register-init/me/documentos-liberados/{$documento['lancamento_item_uuid']}/consumir", [
                'tipo_pagamento' => 'pix',
                'peso_chegada' => '123.450',
                'pix_uuid' => $pix->uuid,
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.sucesso', 'Cadastro realizado com sucesso!');

        $this->assertDatabaseHas('lancamento.operacoes', [
            'lancamento_item_uuid' => $documento['lancamento_item_uuid'],
            'valor_utilizado' => '1500.00',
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
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['dado_bancario_uuid']);

        $this->assertDatabaseMissing('lancamento.operacoes', [
            'lancamento_item_uuid' => $documento['lancamento_item_uuid'],
        ]);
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
    ): array {
        $lancamentoUuid = (string) Str::uuid();
        $lancamentoItemUuid = (string) Str::uuid();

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
            'peso_chegada' => null,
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
            'empresa_uuid' => (string) Str::uuid(),
            'transportadora_uuid' => (string) Str::uuid(),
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
}
