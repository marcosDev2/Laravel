<?php

namespace Tests\Feature\Lancamento;

use App\Models\Crm\Empresa;
use App\Models\Crm\Pessoa;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class AnexarArquivosLancamentoTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_anexa_arquivos_para_lancamento_lancado_com_peso_quando_saldo(): void
    {
        Storage::fake(config('filesystems.default'));
        Carbon::setTestNow('2026-04-08 14:15:16');

        $user = $this->createUser('docfrete@endpoint.test');
        $posto = $this->createPosto('POSTO DOC FRETE');
        $transportadora = $this->createTransportadora('TRANSPORTADORA DOC FRETE');
        $tipoDocumentoUuid = $this->createTipoDocumento('SALDO', 'SD');
        $produtoUuid = $this->createFreteProduto($posto['pessoa_uuid']);
        $itemUuid = $this->createLancamentoItem(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoDocumentoUuid: $tipoDocumentoUuid,
            postoCnpj: $posto['cpf_cnpj'],
            numeroDoc: 'CTE-0001',
            status: 'L',
            valor: '1500.00',
            faturadoTransportadora: false,
            createdAt: now(),
            produtoUuid: $produtoUuid,
        );

        $response = $this->withoutMiddleware()
            ->actingAs($user, 'sanctum')
            ->withHeader('Accept', 'application/json')
            ->post("/api/lancamento/{$itemUuid}/anexos", [
                'peso_chegada' => '123.450',
                'arquivos' => [
                    UploadedFile::fake()->create('comprovante-1.pdf', 120, 'application/pdf'),
                    UploadedFile::fake()->create('comprovante-2.pdf', 120, 'application/pdf'),
                ],
            ]);

        $response->assertCreated()
            ->assertJsonPath('sucesso', 'Cadastro realizado com sucesso!');

        $this->assertDatabaseHas('lancamento.lancamento_item', [
            'uuid' => $itemUuid,
            'lancamento_status' => 'L',
        ]);

        $this->assertDatabaseHas('lancamento.operacoes', [
            'lancamento_item_uuid' => $itemUuid,
            'valor_utilizado' => '1500.00',
            'beneficiario_uuid' => $transportadora['pessoa_uuid'],
            'faturado' => false,
        ]);

        $this->assertDatabaseHas('lancamento.lancamento_anexos', [
            'parcelamento_serial' => 'CTE-0001',
            'usuario_anexo' => $user->uuid,
        ]);

        $storedFiles = Storage::disk(config('filesystems.default'))->allFiles();
        $this->assertNotEmpty($storedFiles);
        $this->assertStringStartsWith(
            "lancamento/anexo-consumo/{$itemUuid}/",
            $storedFiles[0]
        );
    }

    public function test_anexa_arquivos_para_lancamento_reprovado(): void
    {
        Storage::fake(config('filesystems.default'));

        $user = $this->createUser('docfrete.reprovado@endpoint.test');
        $posto = $this->createPosto('POSTO DOC FRETE REPROVADO');
        $transportadora = $this->createTransportadora('TRANSPORTADORA DOC FRETE REPROVADO');
        $tipoDocumentoUuid = $this->createTipoDocumento('ADIANTAMENTO', 'AD');
        $produtoUuid = $this->createFreteProduto($posto['pessoa_uuid']);
        $itemUuid = $this->createLancamentoItem(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoDocumentoUuid: $tipoDocumentoUuid,
            postoCnpj: $posto['cpf_cnpj'],
            numeroDoc: 'CTE-0001-R',
            status: 'R',
            valor: '1500.00',
            faturadoTransportadora: false,
            createdAt: now(),
            produtoUuid: $produtoUuid,
        );

        $response = $this->withoutMiddleware()
            ->actingAs($user, 'sanctum')
            ->withHeader('Accept', 'application/json')
            ->post("/api/lancamento/{$itemUuid}/anexos", [
                'arquivos' => [
                    UploadedFile::fake()->create('comprovante.pdf', 120, 'application/pdf'),
                ],
            ]);

        $response->assertCreated()
            ->assertJsonPath('sucesso', 'Cadastro realizado com sucesso!');

        $this->assertDatabaseHas('lancamento.lancamento_item', [
            'uuid' => $itemUuid,
            'lancamento_status' => 'L',
        ]);
    }

    public function test_anexa_arquivos_para_lancamento_pendente_em_anexo(): void
    {
        Storage::fake(config('filesystems.default'));

        $user = $this->createUser('docfrete.digitalizacao@endpoint.test');
        $posto = $this->createPosto('POSTO DOC FRETE DIGITAL');
        $transportadora = $this->createTransportadora('TRANSPORTADORA DOC FRETE DIGITAL');
        $tipoDocumentoUuid = $this->createTipoDocumento('SALDO', 'SD');
        $produtoUuid = $this->createFreteProduto($posto['pessoa_uuid']);
        $itemUuid = $this->createLancamentoItem(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoDocumentoUuid: $tipoDocumentoUuid,
            postoCnpj: $posto['cpf_cnpj'],
            numeroDoc: 'CTE-0001-D',
            status: 'D',
            valor: '1500.00',
            faturadoTransportadora: false,
            createdAt: now(),
            produtoUuid: $produtoUuid,
        );

        $response = $this->withoutMiddleware()
            ->actingAs($user, 'sanctum')
            ->withHeader('Accept', 'application/json')
            ->post("/api/lancamento/{$itemUuid}/anexos", [
                'peso_chegada' => '123.450',
                'arquivos' => [
                    UploadedFile::fake()->create('comprovante.pdf', 120, 'application/pdf'),
                ],
            ]);

        $response->assertCreated()
            ->assertJsonPath('sucesso', 'Cadastro realizado com sucesso!');

        $this->assertDatabaseHas('lancamento.lancamento_item', [
            'uuid' => $itemUuid,
            'lancamento_status' => 'L',
        ]);
    }

    public function test_anexa_arquivos_rejects_weight_for_non_saldo_document(): void
    {
        $user = $this->createUser('docfrete2@endpoint.test');
        $posto = $this->createPosto('POSTO DOC FRETE 2');
        $transportadora = $this->createTransportadora('TRANSPORTADORA DOC FRETE 2');
        $tipoDocumentoUuid = $this->createTipoDocumento('ADIANTAMENTO', 'AD');
        $produtoUuid = $this->createFreteProduto($posto['pessoa_uuid']);
        $itemUuid = $this->createLancamentoItem(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoDocumentoUuid: $tipoDocumentoUuid,
            postoCnpj: $posto['cpf_cnpj'],
            numeroDoc: 'CTE-0002',
            status: 'P',
            valor: '100.00',
            faturadoTransportadora: false,
            createdAt: now(),
            produtoUuid: $produtoUuid,
        );

        $response = $this->withoutMiddleware()
            ->actingAs($user, 'sanctum')
            ->withHeader('Accept', 'application/json')
            ->post("/api/lancamento/{$itemUuid}/anexos", [
                'peso_chegada' => '10.000',
                'arquivos' => [
                    UploadedFile::fake()->create('comprovante.pdf', 120, 'application/pdf'),
                ],
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['peso_chegada']);
    }

    public function test_anexa_arquivos_rejects_status_nao_permitido(): void
    {
        $user = $this->createUser('docfrete3@endpoint.test');
        $posto = $this->createPosto('POSTO DOC FRETE 3');
        $transportadora = $this->createTransportadora('TRANSPORTADORA DOC FRETE 3');
        $tipoDocumentoUuid = $this->createTipoDocumento('SALDO', 'SD');
        $produtoUuid = $this->createFreteProduto($posto['pessoa_uuid']);
        $itemUuid = $this->createLancamentoItem(
            empresaUuid: $posto['empresa_uuid'],
            transportadoraUuid: $transportadora['pessoa_uuid'],
            tipoDocumentoUuid: $tipoDocumentoUuid,
            postoCnpj: $posto['cpf_cnpj'],
            numeroDoc: 'CTE-0003',
            status: 'P',
            valor: '300.00',
            faturadoTransportadora: false,
            createdAt: now(),
            produtoUuid: $produtoUuid,
        );

        $response = $this->withoutMiddleware()
            ->actingAs($user, 'sanctum')
            ->withHeader('Accept', 'application/json')
            ->post("/api/lancamento/{$itemUuid}/anexos", [
                'peso_chegada' => '10.000',
                'arquivos' => [
                    UploadedFile::fake()->create('comprovante.pdf', 120, 'application/pdf'),
                ],
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'So e permitido anexar arquivos para lancamentos com status Lancado, Reprovado ou Pendente em anexo.');
    }

    private function createUser(string $email): User
    {
        $cpf = (string) random_int(10000000000, 99999999999);
        $email = sprintf('docfrete.%s@example.test', Str::lower(Str::random(8)));

        return User::create([
            'uuid' => (string) Str::uuid(),
            'cpf' => $cpf,
            'senha' => 'password',
            'email' => $email,
            'nome' => 'Usuario Doc Frete',
            'status' => true,
        ]);
    }

    private function createPosto(string $nome): array
    {
        $pessoa = Pessoa::factory()->posto()->create([
            'nome' => $nome,
            'ativo' => true,
        ]);

        $empresaUuid = (string) Str::uuid();

        Empresa::create([
            'uuid' => $empresaUuid,
            'pessoa_uuid' => $pessoa->uuid,
            'ativo' => true,
        ]);

        return [
            'empresa_uuid' => $empresaUuid,
            'pessoa_uuid' => $pessoa->uuid,
            'cpf_cnpj' => (string) DB::table('crm.pessoa')->where('uuid', $pessoa->uuid)->value('cpf_cnpj'),
        ];
    }

    private function createTransportadora(string $nome): array
    {
        $pessoa = Pessoa::factory()->pessoaJuridica()->transportadora()->create([
            'nome' => $nome,
            'ativo' => true,
        ]);

        return [
            'pessoa_uuid' => $pessoa->uuid,
            'cpf_cnpj' => (string) DB::table('crm.pessoa')->where('uuid', $pessoa->uuid)->value('cpf_cnpj'),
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

    private function createFreteProduto(string $pessoaUuid): string
    {
        $uuid = (string) Str::uuid();

        DB::table('comercial.produto_servicos')->insert([
            'uuid' => $uuid,
            'nome' => 'FRETE DOC '.Str::upper(Str::random(8)),
            'codigo' => 'FRETE',
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $uuid;
    }

    private function createLancamentoItem(
        string $empresaUuid,
        string $transportadoraUuid,
        string $tipoDocumentoUuid,
        string $postoCnpj,
        string $numeroDoc,
        string $status,
        string $valor,
        bool $faturadoTransportadora,
        \Illuminate\Support\Carbon $createdAt,
        string $produtoUuid,
    ): string {
        $lancamentoUuid = (string) Str::uuid();
        $itemUuid = (string) Str::uuid();

        DB::table('lancamento.lancamento')->insert([
            'uuid' => $lancamentoUuid,
            'numero_doc' => $numeroDoc,
            'produto_uuid' => $produtoUuid,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);

        DB::table('lancamento.lancamento_item')->insert([
            'uuid' => $itemUuid,
            'valor' => $valor,
            'data' => $createdAt,
            'lancamento_beneficiario_status' => $status,
            'lancamento_status' => $status,
            'saldo_residual' => '0',
            'conferido' => false,
            'valor_taxa_posto_transp' => '0',
            'valor_taxa_transportadora' => '0',
            'cnpj_cpf_beneficiario' => $postoCnpj,
            'token' => (string) Str::uuid(),
            'motivo_reprovacao_uuid' => null,
            'tipo_documento_uuid' => $tipoDocumentoUuid,
            'complemento_uuid' => null,
            'empresa_uuid' => $empresaUuid,
            'transportadora_uuid' => $transportadoraUuid,
            'faturado_transportadora' => $faturadoTransportadora,
            'fatura_transportadora_uuid' => null,
            'lancamento_uuid' => $lancamentoUuid,
            'data_aprovacao' => $status === 'A' ? $createdAt : null,
            'peso_chegada' => null,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);

        return $itemUuid;
    }

    private function onlyDigits(string $value): string
    {
        return preg_replace('/\D+/', '', $value) ?: '';
    }
}
