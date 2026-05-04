<?php

namespace Tests\Feature\Lancamento\Frete;

use App\Actions\Lancamento\DTOs\LancamentoData;
use App\Models\Crm\Empresa;
use App\Models\Crm\Pessoa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class FreteControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_store_creates_lancamento_with_anexos(): void
    {
        Storage::fake(config('filesystems.default'));
        Carbon::setTestNow('2026-04-08 14:15:16');

        $user = $this->createUser('docfrete1@example.com', '12345678901', 'Usuario Doc Frete 1');
        $empresa = $this->createEmpresa('EMPRESA DOC FRETE');
        $transportadora = $this->createTransportadora();
        $produtoUuid = $this->createProduto($empresa['pessoa_uuid']);
        $tipoDocumentoUuid = $this->createTipoDocumento('NOTA FISCAL', 'NF');

        $file = UploadedFile::fake()->create('comprovante.pdf', 120, 'application/pdf');

        $response = $this->postFrete($user, [
            'numero_doc' => '00012345',
            'empresa_uuid' => $empresa['empresa_uuid'],
            'transportadora_uuid' => $transportadora['pessoa_uuid'],
            'tipo_documento_uuid' => $tipoDocumentoUuid,
            'valor' => '1234.56',
            'arquivos' => [$file],
        ]);

        $response->assertCreated()
            ->assertJsonPath('sucesso', 'Documento lancado com sucesso!');

        $itemUuid = $response->json('lancamento_uuid');

        $this->assertDatabaseHas('lancamento.lancamento', [
            'numero_doc' => '12345',
        ]);

        $this->assertDatabaseHas('lancamento.lancamento_item', [
            'uuid' => $itemUuid,
            'valor' => '1234.56',
            'lancamento_status' => 'L',
            'lancamento_beneficiario_status' => 'D',
            'liberado' => false,
            'cnpj_cpf_beneficiario' => $empresa['cpf_cnpj'],
            'empresa_uuid' => $empresa['empresa_uuid'],
            'transportadora_uuid' => $transportadora['pessoa_uuid'],
            'tipo_documento_uuid' => $tipoDocumentoUuid,
            'data' => '2026-04-08 14:15:16',
        ]);

        $this->assertDatabaseHas('lancamento.lancamento_anexos', [
            'parcelamento_serial' => '12345',
        ]);

        $this->assertDatabaseHas('lancamento.operacoes', [
            'lancamento_item_uuid' => $itemUuid,
            'valor_utilizado' => '1234.56',
            'beneficiario_uuid' => $transportadora['pessoa_uuid'],
            'faturado' => false,
        ]);

        $storedFiles = collect(Storage::disk(config('filesystems.default'))->allFiles())
            ->filter(fn (string $path) => str_starts_with($path, "doc-frete/lancamento-item/{$itemUuid}/"));

        $this->assertGreaterThan(0, $storedFiles->count());
        $this->assertTrue(Storage::disk(config('filesystems.default'))->exists($storedFiles->first()));

        $this->assertDatabaseHas('conferencia_log', [
            'lancamento_item_uuid' => $itemUuid,
            'acao' => 'CADASTRAR',
            'usuario_uuid' => $user->uuid,
        ]);
    }

    public function test_store_creates_lancamento_without_arquivos_status_digitalizacao(): void
    {
        $user = $this->createUser('docfrete3@example.com', '12345678903', 'Usuario Doc Frete 3');
        $empresa = $this->createEmpresa('EMPRESA SEM ARQUIVOS');
        $transportadora = $this->createTransportadora();
        $produtoUuid = $this->createProduto($empresa['pessoa_uuid']);
        $tipoDocumentoUuid = $this->createTipoDocumento('NOTA FISCAL', 'NF');

        $response = $this->postFrete($user, [
            'numero_doc' => '00009876',
            'empresa_uuid' => $empresa['empresa_uuid'],
            'transportadora_uuid' => $transportadora['pessoa_uuid'],
            'tipo_documento_uuid' => $tipoDocumentoUuid,
            'valor' => '99.90',
        ]);

        $response->assertCreated();

        $itemUuid = $response->json('lancamento_uuid');

        $this->assertDatabaseHas('lancamento.lancamento', [
            'numero_doc' => '9876',
        ]);

        $this->assertDatabaseHas('lancamento.lancamento_item', [
            'uuid' => $itemUuid,
            'lancamento_status' => 'D',
            'lancamento_beneficiario_status' => 'D',
            'conferido' => false,
            'liberado' => false,
        ]);

        $this->assertDatabaseMissing('lancamento.lancamento_anexos', [
            'parcelamento_serial' => '9876',
        ]);

        $this->assertDatabaseHas('conferencia_log', [
            'lancamento_item_uuid' => $itemUuid,
            'acao' => 'CADASTRAR',
        ]);
    }

    public function test_store_creates_lancamento_with_liberado_true_when_tipo_documento_is_linked(): void
    {
        $user = $this->createUser('docfrete10@example.com', '12345678910', 'Usuario Doc Frete 10');
        $empresa = $this->createEmpresa('EMPRESA LIBERADA');
        $transportadora = $this->createTransportadora();
        $this->createProduto($empresa['pessoa_uuid']);
        $tipoDocumentoUuid = $this->createTipoDocumento('ADIANTAMENTO', 'AD');
        $this->markTipoDocumentoAsLiberado($tipoDocumentoUuid);

        $response = $this->postFrete($user, [
            'numero_doc' => '00022334',
            'empresa_uuid' => $empresa['empresa_uuid'],
            'transportadora_uuid' => $transportadora['pessoa_uuid'],
            'tipo_documento_uuid' => $tipoDocumentoUuid,
            'valor' => '250.00',
        ]);

        $response->assertCreated();

        $this->assertDatabaseHas('lancamento.lancamento_item', [
            'uuid' => $response->json('lancamento_uuid'),
            'tipo_documento_uuid' => $tipoDocumentoUuid,
            'liberado' => true,
        ]);
    }

    public function test_store_uses_codigo_to_resolve_the_product_flow(): void
    {
        $user = $this->createUser('docfrete9@example.com', '12345678909', 'Usuario Doc Frete 9');
        $empresa = $this->createEmpresa('EMPRESA CODIGO DIFERENTE');
        $transportadora = $this->createTransportadora();
        $produtoUuid = $this->createProduto($empresa['pessoa_uuid'], 'OUTRO NOME', 'FRETE');
        $tipoDocumentoUuid = $this->createTipoDocumento('NOTA FISCAL', 'NF');

        $response = $this->postFrete($user, [
            'produto_uuid' => $produtoUuid,
            'numero_doc' => '00011122',
            'empresa_uuid' => $empresa['empresa_uuid'],
            'transportadora_uuid' => $transportadora['pessoa_uuid'],
            'tipo_documento_uuid' => $tipoDocumentoUuid,
            'valor' => '50.00',
        ]);

        $response->assertCreated();
    }

    public function test_store_rejects_duplicate_lancamento(): void
    {
        $user = $this->createUser('docfrete4@example.com', '12345678904', 'Usuario Doc Frete 4');
        $empresa = $this->createEmpresa('EMPRESA DUPLICIDADE');
        $transportadora = $this->createTransportadora();
        $produtoUuid = $this->createProduto($empresa['pessoa_uuid']);
        $tipoDocumentoUuid = $this->createTipoDocumento('NOTA FISCAL', 'NF');
        $file = UploadedFile::fake()->create('comprovante.pdf', 120, 'application/pdf');

        $firstResponse = $this->postFrete($user, [
            'numero_doc' => '999',
            'empresa_uuid' => $empresa['empresa_uuid'],
            'transportadora_uuid' => $transportadora['pessoa_uuid'],
            'tipo_documento_uuid' => $tipoDocumentoUuid,
            'valor' => '100.00',
            'arquivos' => [$file],
        ]);

        $firstResponse->assertCreated();

        $secondResponse = $this->postFrete($user, [
            'numero_doc' => '999',
            'empresa_uuid' => $empresa['empresa_uuid'],
            'transportadora_uuid' => $transportadora['pessoa_uuid'],
            'tipo_documento_uuid' => $tipoDocumentoUuid,
            'valor' => '100.00',
            'arquivos' => [UploadedFile::fake()->create('comprovante-2.pdf', 120, 'application/pdf')],
        ]);

        $secondResponse->assertStatus(422)
            ->assertJsonPath('message', 'Documento ja cadastrado.');
    }

    public function test_store_rodobras_allows_same_doc_with_different_valor(): void
    {
        $user = $this->createUser('docfrete5@example.com', '12345678905', 'Usuario Doc Frete 5');
        $empresa = $this->createEmpresa('RODOBRAS TRANSPORTES', 'RODOBRAS TRANSPORTES');
        $transportadora = $this->createTransportadora();
        $produtoUuid = $this->createProduto($empresa['pessoa_uuid']);
        $tipoDocumentoUuid = $this->createTipoDocumento('NOTA FISCAL', 'NF');

        $firstResponse = $this->postFrete($user, [
            'numero_doc' => '777',
            'empresa_uuid' => $empresa['empresa_uuid'],
            'transportadora_uuid' => $transportadora['pessoa_uuid'],
            'tipo_documento_uuid' => $tipoDocumentoUuid,
            'valor' => '100.00',
            'arquivos' => [UploadedFile::fake()->create('comprovante.pdf', 120, 'application/pdf')],
        ]);

        $firstResponse->assertCreated();

        $secondResponse = $this->postFrete($user, [
            'numero_doc' => '777',
            'empresa_uuid' => $empresa['empresa_uuid'],
            'transportadora_uuid' => $transportadora['pessoa_uuid'],
            'tipo_documento_uuid' => $tipoDocumentoUuid,
            'valor' => '200.00',
            'arquivos' => [UploadedFile::fake()->create('comprovante-2.pdf', 120, 'application/pdf')],
        ]);

        $secondResponse->assertCreated();
    }

    public function test_store_rodobras_rejects_same_doc_with_same_valor(): void
    {
        $user = $this->createUser('docfrete6@example.com', '12345678906', 'Usuario Doc Frete 6');
        $empresa = $this->createEmpresa('RODOBRAS TRANSPORTES', 'RODOBRAS TRANSPORTES');
        $transportadora = $this->createTransportadora();
        $produtoUuid = $this->createProduto($empresa['pessoa_uuid']);
        $tipoDocumentoUuid = $this->createTipoDocumento('NOTA FISCAL', 'NF');

        $firstResponse = $this->postFrete($user, [
            'numero_doc' => '778',
            'empresa_uuid' => $empresa['empresa_uuid'],
            'transportadora_uuid' => $transportadora['pessoa_uuid'],
            'tipo_documento_uuid' => $tipoDocumentoUuid,
            'valor' => '100.00',
            'arquivos' => [UploadedFile::fake()->create('comprovante.pdf', 120, 'application/pdf')],
        ]);

        $firstResponse->assertCreated();

        $secondResponse = $this->postFrete($user, [
            'numero_doc' => '778',
            'empresa_uuid' => $empresa['empresa_uuid'],
            'transportadora_uuid' => $transportadora['pessoa_uuid'],
            'tipo_documento_uuid' => $tipoDocumentoUuid,
            'valor' => '100.00',
            'arquivos' => [UploadedFile::fake()->create('comprovante-2.pdf', 120, 'application/pdf')],
        ]);

        $secondResponse->assertStatus(422)
            ->assertJsonPath('message', 'Documento ja cadastrado.');
    }

    public function test_store_rodobras_allows_same_doc_without_valor_when_effective_value_differs(): void
    {
        $user = $this->createUser('docfrete6b@example.com', '12345678915', 'Usuario Doc Frete 6B');
        $empresa = $this->createEmpresa('RODOBRAS TRANSPORTES', 'RODOBRAS TRANSPORTES');
        $transportadora = $this->createTransportadora();
        $produtoUuid = $this->createProduto($empresa['pessoa_uuid']);
        $tipoDocumentoUuid = $this->createTipoDocumento('NOTA FISCAL', 'NF');

        $firstResponse = $this->postFrete($user, [
            'numero_doc' => '779',
            'empresa_uuid' => $empresa['empresa_uuid'],
            'transportadora_uuid' => $transportadora['pessoa_uuid'],
            'tipo_documento_uuid' => $tipoDocumentoUuid,
            'valor' => '100.00',
            'arquivos' => [UploadedFile::fake()->create('comprovante.pdf', 120, 'application/pdf')],
        ]);

        $firstResponse->assertCreated();

        $secondResponse = $this->postFrete($user, [
            'numero_doc' => '779',
            'empresa_uuid' => $empresa['empresa_uuid'],
            'transportadora_uuid' => $transportadora['pessoa_uuid'],
            'tipo_documento_uuid' => $tipoDocumentoUuid,
        ]);

        $secondResponse->assertCreated();
    }

    public function test_store_validates_required_fields(): void
    {
        $user = $this->createUser('docfrete7@example.com', '12345678907', 'Usuario Doc Frete 7');
        $empresa = $this->createEmpresa('EMPRESA CAMPOS OBRIGATORIOS');
        $this->createProduto($empresa['pessoa_uuid']);

        $response = $this->postFrete($user, []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['numero_doc', 'transportadora_uuid', 'tipo_documento_uuid']);
    }

    public function test_store_rejects_peso_chegada_for_non_saldo_tipo(): void
    {
        $user = $this->createUser('docfrete8@example.com', '12345678908', 'Usuario Doc Frete 8');
        $empresa = $this->createEmpresa('EMPRESA PESO');
        $transportadora = $this->createTransportadora();
        $produtoUuid = $this->createProduto($empresa['pessoa_uuid']);
        $tipoDocumentoUuid = $this->createTipoDocumento('NOTA FISCAL', 'NF');

        $response = $this->postFrete($user, [
            'numero_doc' => '123',
            'empresa_uuid' => $empresa['empresa_uuid'],
            'transportadora_uuid' => $transportadora['pessoa_uuid'],
            'tipo_documento_uuid' => $tipoDocumentoUuid,
            'valor' => '10.00',
            'peso_chegada' => '500',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['peso_chegada']);
    }

    public function test_store_requires_valor_when_arquivos_present(): void
    {
        $user = $this->createUser('docfrete9@example.com', '12345678909', 'Usuario Doc Frete 9');
        $empresa = $this->createEmpresa('EMPRESA VALOR');
        $transportadora = $this->createTransportadora();
        $produtoUuid = $this->createProduto($empresa['pessoa_uuid']);
        $tipoDocumentoUuid = $this->createTipoDocumento('NOTA FISCAL', 'NF');

        $response = $this->postFrete($user, [
            'numero_doc' => '888',
            'empresa_uuid' => $empresa['empresa_uuid'],
            'transportadora_uuid' => $transportadora['pessoa_uuid'],
            'tipo_documento_uuid' => $tipoDocumentoUuid,
            'arquivos' => [UploadedFile::fake()->create('comprovante.pdf', 120, 'application/pdf')],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['valor']);
    }

    public function test_store_rejects_valor_above_25000_for_saldo(): void
    {
        $user = $this->createUser('docfrete10@example.com', '12345678910', 'Usuario Doc Frete 10');
        $empresa = $this->createEmpresa('EMPRESA SALDO VALOR');
        $transportadora = $this->createTransportadora();
        $produtoUuid = $this->createProduto($empresa['pessoa_uuid']);
        $tipoDocumentoUuid = $this->createTipoDocumento('SALDO', 'SD');

        $response = $this->postFrete($user, [
            'numero_doc' => '124',
            'empresa_uuid' => $empresa['empresa_uuid'],
            'transportadora_uuid' => $transportadora['pessoa_uuid'],
            'tipo_documento_uuid' => $tipoDocumentoUuid,
            'valor' => '25001',
            'peso_chegada' => '100',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'O valor maximo para documento saldo e R$ 25.000,00.');
    }

    public function test_store_rejects_valor_above_35000_for_non_saldo(): void
    {
        $user = $this->createUser('docfrete11@example.com', '12345678911', 'Usuario Doc Frete 11');
        $empresa = $this->createEmpresa('EMPRESA VALOR MAX');
        $transportadora = $this->createTransportadora();
        $produtoUuid = $this->createProduto($empresa['pessoa_uuid']);
        $tipoDocumentoUuid = $this->createTipoDocumento('NOTA FISCAL', 'NF');

        $response = $this->postFrete($user, [
            'numero_doc' => '125',
            'empresa_uuid' => $empresa['empresa_uuid'],
            'transportadora_uuid' => $transportadora['pessoa_uuid'],
            'tipo_documento_uuid' => $tipoDocumentoUuid,
            'valor' => '35001',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['valor']);
    }

    public function test_store_rejects_inactive_empresa(): void
    {
        $user = $this->createUser('docfrete12@example.com', '12345678912', 'Usuario Doc Frete 12');
        $empresa = $this->createEmpresa('EMPRESA INATIVA');
        $transportadora = $this->createTransportadora();
        $produtoUuid = $this->createProduto($empresa['pessoa_uuid']);
        $tipoDocumentoUuid = $this->createTipoDocumento('NOTA FISCAL', 'NF');

        DB::table('crm.empresa')->where('uuid', $empresa['empresa_uuid'])->update(['ativo' => false]);

        $response = $this->postFrete($user, [
            'numero_doc' => '126',
            'empresa_uuid' => $empresa['empresa_uuid'],
            'transportadora_uuid' => $transportadora['pessoa_uuid'],
            'tipo_documento_uuid' => $tipoDocumentoUuid,
            'valor' => '10.00',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Essa empresa nao esta ativa!');
    }

    public function test_store_rejects_inactive_transportadora(): void
    {
        $user = $this->createUser('docfrete13@example.com', '12345678913', 'Usuario Doc Frete 13');
        $empresa = $this->createEmpresa('EMPRESA TRANSPORTADORA INATIVA');
        $transportadora = $this->createTransportadora();
        $produtoUuid = $this->createProduto($empresa['pessoa_uuid']);
        $tipoDocumentoUuid = $this->createTipoDocumento('NOTA FISCAL', 'NF');

        DB::table('crm.pessoa')->where('uuid', $transportadora['pessoa_uuid'])->update(['ativo' => false]);

        $response = $this->postFrete($user, [
            'numero_doc' => '127',
            'empresa_uuid' => $empresa['empresa_uuid'],
            'transportadora_uuid' => $transportadora['pessoa_uuid'],
            'tipo_documento_uuid' => $tipoDocumentoUuid,
            'valor' => '10.00',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Essa transportadora nao esta ativa!');
    }

    public function test_store_requires_authentication(): void
    {
        $this->withMiddleware();

        $empresa = $this->createEmpresa('EMPRESA AUTH');
        $transportadora = $this->createTransportadora();
        $produtoUuid = $this->createProduto($empresa['pessoa_uuid']);
        $tipoDocumentoUuid = $this->createTipoDocumento('NOTA FISCAL', 'NF');

        $response = $this->postFrete(null, [
            'numero_doc' => '128',
            'empresa_uuid' => $empresa['empresa_uuid'],
            'transportadora_uuid' => $transportadora['pessoa_uuid'],
            'tipo_documento_uuid' => $tipoDocumentoUuid,
            'valor' => '10.00',
        ]);

        $response->assertStatus(401);
    }

    public function test_store_rejects_transportadora_that_is_not_registered_as_transportadora(): void
    {
        $user = $this->createUser('docfrete15@example.com', '12345678915', 'Usuario Doc Frete 15');
        $empresa = $this->createEmpresa('EMPRESA TRANSP INVALIDA');
        $transportadoraPessoa = $this->createPessoaAtivaSemTransportadora('Pessoa sem transportadora');
        $produtoUuid = $this->createProduto($empresa['pessoa_uuid']);
        $tipoDocumentoUuid = $this->createTipoDocumento('NOTA FISCAL', 'NF');

        $this->actingAs($user, 'sanctum');

        $action = app(\App\Actions\Lancamento\Produtos\Frete\GerarLancamentoFreteAction::class);

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $this->expectExceptionMessage('Essa transportadora nao esta ativa!');

        $action->execute(new LancamentoData(
            produtoUuid: $produtoUuid,
            numeroDoc: '130',
            empresaUuid: $empresa['empresa_uuid'],
            transportadoraUuid: $transportadoraPessoa->uuid,
            tipoDocumentoUuid: $tipoDocumentoUuid,
            valor: 10.00,
        ));
    }

    public function test_store_creates_saldo_lancamento_with_peso_chegada(): void
    {
        $user = $this->createUser('docfrete14@example.com', '12345678914', 'Usuario Doc Frete 14');
        $empresa = $this->createEmpresa('EMPRESA SALDO OK');
        $transportadora = $this->createTransportadora();
        $produtoUuid = $this->createProduto($empresa['pessoa_uuid']);
        $tipoDocumentoUuid = $this->createTipoDocumento('SALDO', 'SD');

        $response = $this->postFrete($user, [
            'numero_doc' => '0002121',
            'empresa_uuid' => $empresa['empresa_uuid'],
            'transportadora_uuid' => $transportadora['pessoa_uuid'],
            'tipo_documento_uuid' => $tipoDocumentoUuid,
            'valor' => '500.00',
            'peso_chegada' => '1500.50',
        ]);

        $response->assertCreated();

        $itemUuid = $response->json('lancamento_uuid');

        $this->assertDatabaseHas('lancamento.lancamento_item', [
            'uuid' => $itemUuid,
            'peso_chegada' => '1500.500',
        ]);
    }

    public function test_store_rejects_saldo_without_peso_chegada(): void
    {
        $user = $this->createUser('docfrete2@example.com', '12345678902', 'Usuario Doc Frete 2');
        $empresa = $this->createEmpresa('EMPRESA SALDO');
        $transportadora = $this->createTransportadora();
        $produtoUuid = $this->createProduto($empresa['pessoa_uuid']);
        $tipoDocumentoUuid = $this->createTipoDocumento('SALDO', 'SD');

        $response = $this->postFrete($user, [
            'numero_doc' => '000777',
            'empresa_uuid' => $empresa['empresa_uuid'],
            'transportadora_uuid' => $transportadora['pessoa_uuid'],
            'tipo_documento_uuid' => $tipoDocumentoUuid,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['peso_chegada']);
    }

    private function createEmpresa(string $nome, ?string $nomeFantasia = null): array
    {
        $pessoa = Pessoa::factory()->pessoaJuridica()->create([
            'nome' => $nome,
            'ativo' => true,
        ]);

        Empresa::create([
            'uuid' => (string) Str::uuid(),
            'pessoa_uuid' => $pessoa->uuid,
            'ativo' => true,
        ]);

        if ($nomeFantasia !== null) {
            DB::table('crm.juridica')->where('pessoa_uuid', $pessoa->uuid)->update([
                'nome_fantasia' => $nomeFantasia,
            ]);
        }

        return [
            'empresa_uuid' => (string) DB::table('crm.empresa')->where('pessoa_uuid', $pessoa->uuid)->value('uuid'),
            'pessoa_uuid' => $pessoa->uuid,
            'nome' => $pessoa->nome,
            'cpf_cnpj' => $pessoa->cpf_cnpj,
        ];
    }

    private function createTransportadora(): array
    {
        $pessoa = Pessoa::factory()->pessoaJuridica()->transportadora()->create([
            'nome' => 'TRANSPORTADORA TESTE',
            'ativo' => true,
            'transportadora' => true,
        ]);

        return [
            'pessoa_uuid' => $pessoa->uuid,
            'nome' => $pessoa->nome,
            'cpf_cnpj' => $pessoa->cpf_cnpj,
        ];
    }

    private function createPessoaAtivaSemTransportadora(string $nome): Pessoa
    {
        return Pessoa::factory()->pessoaJuridica()->create([
            'nome' => $nome,
            'ativo' => true,
            'transportadora' => false,
        ]);
    }

    private function createUser(string $email, string $cpf, string $nome): User
    {
        return User::create([
            'pessoa_uuid' => null,
            'email' => $email,
            'nome' => $nome,
            'cpf' => $cpf,
            'senha' => 'password',
            'status' => true,
        ]);
    }

    private function createProduto(string $empresaPessoaUuid, string $nome = 'DOCUMENTO DE FRETE', string $codigo = 'FRETE'): string
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('comercial.produto_servicos')->insert([
            'uuid' => $uuid,
            'nome' => $nome,
            'codigo' => $codigo,
            'ativo' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $uuid;
    }

    private function createTipoDocumento(string $nome, string $sigla): string
    {
        $uuid = (string) Str::uuid();
        $now = now();

        DB::table('faturamento.tipo_documento')->insert([
            'uuid' => $uuid,
            'nome' => $nome,
            'sigla' => $sigla,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $uuid;
    }

    private function markTipoDocumentoAsLiberado(string $tipoDocumentoUuid): void
    {
        DB::table('faturamento.tipo_documento_liberado')->insert([
            'uuid' => (string) Str::uuid(),
            'tipo_documento_uuid' => $tipoDocumentoUuid,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function postFrete(?User $user, array $payload)
    {
        Storage::fake(config('filesystems.default'));

        $test = $this->withHeader('Accept', 'application/json');

        if (! isset($payload['produto_uuid'])) {
            $payload['produto_uuid'] = (string) DB::table('comercial.produto_servicos')
                ->where('ativo', true)
                ->whereRaw('upper(codigo) = ?', ['FRETE'])
                ->value('uuid');
        }

        $files = $payload['arquivos'] ?? [];
        unset($payload['arquivos']);

        $requestPayload = [
            'data' => json_encode($payload),
        ];

        if ($files !== []) {
            $requestPayload['arquivos'] = $files;
        }

        if ($user) {
            $test = $test->actingAs($user, 'sanctum');
        }

        return $test->post('/api/lancamento', $requestPayload);
    }
}
