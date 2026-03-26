<?php

namespace Tests\Feature\Lancamento\DocFrete;

use App\Models\Crm\Empresa;
use App\Models\Crm\Pessoa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class DocFreteControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_store_creates_lancamento_with_anexos(): void
    {
        Storage::fake(config('filesystems.default'));

        $user = $this->createUser('docfrete1@example.com', '12345678901', 'Usuario Doc Frete 1');
        $empresa = $this->createEmpresa('EMPRESA DOC FRETE');
        $transportadora = $this->createTransportadora();
        $produtoUuid = $this->createProduto($empresa['pessoa_uuid']);
        $tipoDocumentoUuid = $this->createTipoDocumento('NOTA FISCAL', 'NF');

        $file = UploadedFile::fake()->create('comprovante.pdf', 120, 'application/pdf');

        $response = $this->postDocFrete($user, [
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
            'cnpj_cpf_beneficiario' => $empresa['cpf_cnpj'],
            'empresa_uuid' => $empresa['empresa_uuid'],
            'transportadora_uuid' => $transportadora['pessoa_uuid'],
            'tipo_documento_uuid' => $tipoDocumentoUuid,
        ]);

        $this->assertDatabaseHas('lancamento.lancamento_anexos', [
            'parcelamento_serial' => '12345',
        ]);

        $storedFiles = collect(Storage::disk(config('filesystems.default'))->allFiles())
            ->filter(fn (string $path) => str_starts_with($path, "doc-frete/lancamento-item/{$itemUuid}/"));

        $this->assertGreaterThan(0, $storedFiles->count());
        Storage::disk(config('filesystems.default'))->assertExists($storedFiles->first());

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

        $response = $this->postDocFrete($user, [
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
        ]);

        $this->assertDatabaseMissing('lancamento.lancamento_anexos', [
            'parcelamento_serial' => '9876',
        ]);

        $this->assertDatabaseHas('conferencia_log', [
            'lancamento_item_uuid' => $itemUuid,
            'acao' => 'CADASTRAR',
        ]);
    }

    public function test_store_rejects_duplicate_lancamento(): void
    {
        $user = $this->createUser('docfrete4@example.com', '12345678904', 'Usuario Doc Frete 4');
        $empresa = $this->createEmpresa('EMPRESA DUPLICIDADE');
        $transportadora = $this->createTransportadora();
        $produtoUuid = $this->createProduto($empresa['pessoa_uuid']);
        $tipoDocumentoUuid = $this->createTipoDocumento('NOTA FISCAL', 'NF');
        $file = UploadedFile::fake()->create('comprovante.pdf', 120, 'application/pdf');

        $firstResponse = $this->postDocFrete($user, [
            'numero_doc' => '999',
            'empresa_uuid' => $empresa['empresa_uuid'],
            'transportadora_uuid' => $transportadora['pessoa_uuid'],
            'tipo_documento_uuid' => $tipoDocumentoUuid,
            'valor' => '100.00',
            'arquivos' => [$file],
        ]);

        $firstResponse->assertCreated();

        $secondResponse = $this->postDocFrete($user, [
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

        $firstResponse = $this->postDocFrete($user, [
            'numero_doc' => '777',
            'empresa_uuid' => $empresa['empresa_uuid'],
            'transportadora_uuid' => $transportadora['pessoa_uuid'],
            'tipo_documento_uuid' => $tipoDocumentoUuid,
            'valor' => '100.00',
            'arquivos' => [UploadedFile::fake()->create('comprovante.pdf', 120, 'application/pdf')],
        ]);

        $firstResponse->assertCreated();

        $secondResponse = $this->postDocFrete($user, [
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

        $firstResponse = $this->postDocFrete($user, [
            'numero_doc' => '778',
            'empresa_uuid' => $empresa['empresa_uuid'],
            'transportadora_uuid' => $transportadora['pessoa_uuid'],
            'tipo_documento_uuid' => $tipoDocumentoUuid,
            'valor' => '100.00',
            'arquivos' => [UploadedFile::fake()->create('comprovante.pdf', 120, 'application/pdf')],
        ]);

        $firstResponse->assertCreated();

        $secondResponse = $this->postDocFrete($user, [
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

        $firstResponse = $this->postDocFrete($user, [
            'numero_doc' => '779',
            'empresa_uuid' => $empresa['empresa_uuid'],
            'transportadora_uuid' => $transportadora['pessoa_uuid'],
            'tipo_documento_uuid' => $tipoDocumentoUuid,
            'valor' => '100.00',
            'arquivos' => [UploadedFile::fake()->create('comprovante.pdf', 120, 'application/pdf')],
        ]);

        $firstResponse->assertCreated();

        $secondResponse = $this->postDocFrete($user, [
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

        $response = $this->postDocFrete($user, []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['numero_doc', 'empresa_uuid', 'transportadora_uuid', 'tipo_documento_uuid']);
    }

    public function test_store_rejects_peso_chegada_for_non_saldo_tipo(): void
    {
        $user = $this->createUser('docfrete8@example.com', '12345678908', 'Usuario Doc Frete 8');
        $empresa = $this->createEmpresa('EMPRESA PESO');
        $transportadora = $this->createTransportadora();
        $produtoUuid = $this->createProduto($empresa['pessoa_uuid']);
        $tipoDocumentoUuid = $this->createTipoDocumento('NOTA FISCAL', 'NF');

        $response = $this->postDocFrete($user, [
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

        $response = $this->postDocFrete($user, [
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

        $response = $this->postDocFrete($user, [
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

        $response = $this->postDocFrete($user, [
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

        $response = $this->postDocFrete($user, [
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

        $response = $this->postDocFrete($user, [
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

        $response = $this->postDocFrete(null, [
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

        $action = app(\App\Actions\Lancamento\DocFrete\CreateLancamentoDocFreteAction::class);

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $this->expectExceptionMessage('Essa transportadora nao esta ativa!');

        $action->execute([
            'numero_doc' => '130',
            'empresa_uuid' => $empresa['empresa_uuid'],
            'transportadora_uuid' => $transportadoraPessoa->uuid,
            'tipo_documento_uuid' => $tipoDocumentoUuid,
            'valor' => '10.00',
        ]);
    }

    public function test_store_creates_saldo_lancamento_with_peso_chegada(): void
    {
        $user = $this->createUser('docfrete14@example.com', '12345678914', 'Usuario Doc Frete 14');
        $empresa = $this->createEmpresa('EMPRESA SALDO OK');
        $transportadora = $this->createTransportadora();
        $produtoUuid = $this->createProduto($empresa['pessoa_uuid']);
        $tipoDocumentoUuid = $this->createTipoDocumento('SALDO', 'SD');

        $response = $this->postDocFrete($user, [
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

    public function test_index_lists_frete_lancamentos_grouped_by_posto_and_transportadora(): void
    {
        $user = $this->createUser('docfrete15@example.com', '12345678915', 'Usuario Doc Frete 15');
        $empresa = $this->createEmpresa('AUTO POSTO TESTE');
        $transportadora = $this->createTransportadora();
        $this->createProduto($empresa['pessoa_uuid']);
        $tipoDocumentoUuid = $this->createTipoDocumento('NOTA FISCAL', 'NF');

        $this->postDocFrete($user, [
            'numero_doc' => '0004321',
            'empresa_uuid' => $empresa['empresa_uuid'],
            'transportadora_uuid' => $transportadora['pessoa_uuid'],
            'tipo_documento_uuid' => $tipoDocumentoUuid,
            'valor' => '123.45',
        ])->assertCreated();

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/posto/consulta-lancamento');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    [
                        'id_posto',
                        'razao_social_posto',
                        'cpf_cnpj_posto',
                        'transportadoras' => [
                            [
                                'cnpj_trasnportadora',
                                'id_transportadora',
                                'razao_social_transportadora',
                                'docs' => [
                                    [
                                        'codigo',
                                        'uuid',
                                        'status',
                                        'produto',
                                        'valor_pag',
                                        'numero_doc',
                                        'data_lancamento',
                                        'nome_tipo_documento',
                                        'cpf_beneficiado',
                                        'nome_beneficiado',
                                        'nome_proprietario',
                                        'cpf_cnpj_proprietario',
                                        'placa',
                                        'fat_posto',
                                        'fat_transp',
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
                'meta',
                'links',
            ])
            ->assertJsonPath('data.0.razao_social_posto', 'AUTO POSTO TESTE')
            ->assertJsonPath('data.0.transportadoras.0.razao_social_transportadora', 'TRANSPORTADORA TESTE')
            ->assertJsonPath('data.0.transportadoras.0.docs.0.numero_doc', '4321')
            ->assertJsonPath('data.0.transportadoras.0.docs.0.nome_tipo_documento', 'NOTA FISCAL')
            ->assertJsonPath('data.0.transportadoras.0.docs.0.cpf_beneficiado', $empresa['cpf_cnpj']);
    }

    public function test_store_rejects_saldo_without_peso_chegada(): void
    {
        $user = $this->createUser('docfrete2@example.com', '12345678902', 'Usuario Doc Frete 2');
        $empresa = $this->createEmpresa('EMPRESA SALDO');
        $transportadora = $this->createTransportadora();
        $produtoUuid = $this->createProduto($empresa['pessoa_uuid']);
        $tipoDocumentoUuid = $this->createTipoDocumento('SALDO', 'SD');

        $response = $this->postDocFrete($user, [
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

    private function createProduto(string $empresaPessoaUuid): string
    {
        $uuid = '44dbc15c-819a-4427-ac7c-c90fb652119e';
        $now = now();

        DB::table('comercial.produto_servicos')->insert([
            'uuid' => $uuid,
            'nome' => 'PRODUTO TESTE',
            'ativo' => true,
            'empresa_uuid' => $empresaPessoaUuid,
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

    private function postDocFrete(?User $user, array $payload)
    {
        Storage::fake(config('filesystems.default'));

        $test = $this->withHeader('Accept', 'application/json');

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

        return $test->post('/api/lancamento/frete', $requestPayload);
    }
}
