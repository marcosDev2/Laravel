<?php

namespace Tests\Feature\Auth;

use App\Models\Auth\MobileRegisterProfile;
use App\Models\Crm\Fisica;
use App\Models\Crm\Pessoa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class MobileRegisterReleasedDocumentsTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_list_my_released_documents_returns_only_due_unconsumed_documents_for_motorista(): void
    {
        Carbon::setTestNow('2026-05-04 09:00:00');

        if (! Schema::hasColumn('lancamento.lancamento_item', 'liberado')) {
            $this->markTestSkipped('Ambiente de teste sem a coluna lancamento.lancamento_item.liberado.');
        }

        $motoristaCpf = '84539241026';
        $outroMotoristaCpf = '50318462097';

        $user = $this->createMotoristaUserWithProfile($motoristaCpf);
        $tipoSaldoUuid = $this->createTipoDocumento('SALDO', 'SD');
        $tipoAdiantamentoUuid = $this->createTipoDocumento('ADIANTAMENTO', 'AD');
        $produtoUuid = $this->createProdutoFrete();

        $cpfMatchDocument = $this->createReleasedDocument(
            motoristaPessoaUuid: null,
            motoristaCpf: $motoristaCpf,
            produtoUuid: $produtoUuid,
            tipoDocumentoUuid: $tipoSaldoUuid,
            tipoDocumentoNome: 'SALDO',
            tipoDocumentoSigla: 'SD',
            numeroDoc: 'CTE-CPF',
            valor: '1500.00',
            dataLiberacao: '2026-05-03 00:00:00',
            liberado: true,
            consumido: false,
        );

        $pessoaMatchDocument = $this->createReleasedDocument(
            motoristaPessoaUuid: $user->pessoa_uuid,
            motoristaCpf: null,
            produtoUuid: $produtoUuid,
            tipoDocumentoUuid: $tipoAdiantamentoUuid,
            tipoDocumentoNome: 'ADIANTAMENTO',
            tipoDocumentoSigla: 'AD',
            numeroDoc: 'CTE-PESSOA',
            valor: '2000.50',
            dataLiberacao: '2026-05-04 00:00:00',
            liberado: true,
            consumido: false,
        );

        $this->createReleasedDocument(
            motoristaPessoaUuid: $user->pessoa_uuid,
            motoristaCpf: $motoristaCpf,
            produtoUuid: $produtoUuid,
            tipoDocumentoUuid: $tipoAdiantamentoUuid,
            tipoDocumentoNome: 'ADIANTAMENTO',
            tipoDocumentoSigla: 'AD',
            numeroDoc: 'CTE-FUTURO',
            valor: '500.00',
            dataLiberacao: '2026-05-05 00:00:00',
            liberado: true,
            consumido: false,
        );

        $this->createReleasedDocument(
            motoristaPessoaUuid: $user->pessoa_uuid,
            motoristaCpf: $motoristaCpf,
            produtoUuid: $produtoUuid,
            tipoDocumentoUuid: $tipoAdiantamentoUuid,
            tipoDocumentoNome: 'ADIANTAMENTO',
            tipoDocumentoSigla: 'AD',
            numeroDoc: 'CTE-BLOQUEADO',
            valor: '300.00',
            dataLiberacao: '2026-05-03 00:00:00',
            liberado: false,
            consumido: false,
        );

        $this->createReleasedDocument(
            motoristaPessoaUuid: $user->pessoa_uuid,
            motoristaCpf: $motoristaCpf,
            produtoUuid: $produtoUuid,
            tipoDocumentoUuid: $tipoAdiantamentoUuid,
            tipoDocumentoNome: 'ADIANTAMENTO',
            tipoDocumentoSigla: 'AD',
            numeroDoc: 'CTE-CONSUMIDO',
            valor: '999.99',
            dataLiberacao: '2026-05-03 00:00:00',
            liberado: true,
            consumido: true,
        );

        $outroMotorista = $this->createMotoristaUserWithProfile($outroMotoristaCpf);

        $this->createReleasedDocument(
            motoristaPessoaUuid: $outroMotorista->pessoa_uuid,
            motoristaCpf: $outroMotoristaCpf,
            produtoUuid: $produtoUuid,
            tipoDocumentoUuid: $tipoSaldoUuid,
            tipoDocumentoNome: 'SALDO',
            tipoDocumentoSigla: 'SD',
            numeroDoc: 'CTE-OUTRO',
            valor: '888.00',
            dataLiberacao: '2026-05-03 00:00:00',
            liberado: true,
            consumido: false,
        );

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/mobile-register-init/me/documentos-liberados');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.lancamento_item_uuid', $cpfMatchDocument['lancamento_item_uuid'])
            ->assertJsonPath('data.0.lancamento_uuid', $cpfMatchDocument['lancamento_uuid'])
            ->assertJsonPath('data.0.tipo_documento_sigla', 'SD')
            ->assertJsonPath('data.0.cte', 'CTE-CPF')
            ->assertJsonPath('data.0.valor', '1500.00')
            ->assertJsonPath('data.1.lancamento_item_uuid', $pessoaMatchDocument['lancamento_item_uuid'])
            ->assertJsonPath('data.1.lancamento_uuid', $pessoaMatchDocument['lancamento_uuid'])
            ->assertJsonPath('data.1.tipo_documento_sigla', 'AD')
            ->assertJsonPath('data.1.cte', 'CTE-PESSOA')
            ->assertJsonPath('data.1.valor', '2000.50');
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

    /**
     * @return array{lancamento_uuid:string,lancamento_item_uuid:string}
     */
    private function createReleasedDocument(
        ?string $motoristaPessoaUuid,
        ?string $motoristaCpf,
        string $produtoUuid,
        string $tipoDocumentoUuid,
        string $tipoDocumentoNome,
        string $tipoDocumentoSigla,
        string $numeroDoc,
        string $valor,
        string $dataLiberacao,
        bool $liberado,
        bool $consumido,
    ): array {
        $lancamentoUuid = (string) Str::uuid();
        $lancamentoItemUuid = (string) Str::uuid();
        $empresaUuid = $this->createEmpresaUuid();
        $transportadoraPessoaUuid = $this->createTransportadoraPessoaUuid();

        DB::table('faturamento.tipo_documento')->updateOrInsert(
            ['uuid' => $tipoDocumentoUuid],
            [
                'nome' => $tipoDocumentoNome,
                'sigla' => $tipoDocumentoSigla,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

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
            'lancamento_status' => 'L',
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

        if ($consumido) {
            DB::table('lancamento.operacoes')->insert([
                'uuid' => (string) Str::uuid(),
                'valor_utilizado' => $valor,
                'valor_taxa_beneficiario' => 0,
                'data_utilizacao' => now()->toDateString(),
                'faturado' => false,
                'beneficiario_uuid' => $motoristaPessoaUuid ?? $this->createBeneficiarioPessoaUuid(),
                'fatura_uuid' => null,
                'lancamento_item_uuid' => $lancamentoItemUuid,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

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

    private function createBeneficiarioPessoaUuid(): string
    {
        $pessoaUuid = (string) Str::uuid();

        DB::table('crm.pessoa')->insert([
            'uuid' => $pessoaUuid,
            'internacional' => false,
            'ruc' => null,
            'cpf_cnpj' => str_pad((string) random_int(1, 99999999999), 11, '0', STR_PAD_LEFT),
            'pf_pj' => 'PF',
            'nome' => 'BENEFICIARIO TESTE '.Str::upper(Str::random(6)),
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
            'created_at' => now(),
            'updated_at' => now(),
            'deleted_at' => null,
        ]);

        return $pessoaUuid;
    }
}
