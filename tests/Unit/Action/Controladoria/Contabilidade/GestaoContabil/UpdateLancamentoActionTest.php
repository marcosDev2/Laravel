<?php

namespace Tests\Unit\Action\Controladoria\Contabilidade\GestaoContabil;

use App\Actions\Controladoria\Contabilidade\GestaoContabil\UpdateLancamentoAction;
use App\Models\Controladoria\Contabilidade\GestaoContabil\Lancamento;
use App\Models\Controladoria\Contabilidade\GestaoContabil\LancamentoDetalhado;
use App\Models\Controladoria\PlanoDeContas;
use App\Models\Crm\Empresa;
use App\Models\Crm\Pessoa;
use App\Repositories\Controladoria\Contabilidade\GestaoContabil\LancamentoRepository;
use App\Repositories\Controladoria\HistoricoRepository;
use App\Repositories\Controladoria\PlanoDeContaRepository;
use App\Repositories\Crm\EmpresaRepository;
use App\Repositories\Crm\PessoaRepository;
use Illuminate\Container\Container;
use Illuminate\Database\ConnectionResolver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\SQLiteConnection;
use Illuminate\Events\Dispatcher;
use DomainException;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;

class UpdateLancamentoActionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $pdo = new \PDO('sqlite::memory:');
        $connection = new SQLiteConnection($pdo);
        $resolver = new ConnectionResolver(['testing' => $connection]);
        $resolver->setDefaultConnection('testing');

        Model::setConnectionResolver($resolver);
        Model::setEventDispatcher(new Dispatcher(new Container()));
    }

    public function test_execute_updates_basic_fields_and_rebuilds_detalhes_when_needed(): void
    {
        $lancamento = $this->makeLancamentoStub([
            'uuid' => 'lanc-uuid',
            'empresa_uuid' => 'empresa-old',
            'pessoa_uuid' => 'pessoa-old',
            'valor' => '100.00',
            'data_lancamento' => '2024-01-01',
            'documento' => 'NF-OLD',
        ], new Collection([
            (object) [
                'tipo_lancamento_detalhado' => LancamentoDetalhado::TIPO_DEBITO,
                'conta_uuid' => 'debito-old',
                'historico_uuid' => 'hist-old',
            ],
            (object) [
                'tipo_lancamento_detalhado' => LancamentoDetalhado::TIPO_CREDITO,
                'conta_uuid' => 'credito-old',
                'historico_uuid' => 'hist-old',
            ],
        ]));

        $lancamentoRepo = $this->createMock(LancamentoRepository::class);
        $lancamentoRepo->expects($this->once())
            ->method('findByUuid')
            ->with('lanc-uuid')
            ->willReturn($lancamento);

        $empresaRepo = $this->createMock(EmpresaRepository::class);
        $empresaRepo->expects($this->once())
            ->method('getByPessoaUuid')
            ->with('empresa-new')
            ->willReturn($this->makeEmpresa('empresa-new-resolved'));

        $pessoaRepo = $this->createMock(PessoaRepository::class);
        $pessoaRepo->expects($this->once())
            ->method('findByUuid')
            ->with('pessoa-new')
            ->willReturn($this->makePessoa('pessoa-new-resolved'));

        $historicoRepo = $this->createMock(HistoricoRepository::class);
        $historicoRepo->expects($this->never())->method($this->anything());

        $planoRepo = $this->createMock(PlanoDeContaRepository::class);
        $planoRepo->expects($this->exactly(2))
            ->method('findByUuid')
            ->willReturnMap([
                ['debito-new', $this->makePlano('debito-new-resolved')],
                ['credito-new', $this->makePlano('credito-new-resolved')],
            ]);

        $lancamentoRepo->expects($this->once())
            ->method('updateWithDetalhes')
            ->with(
                $this->identicalTo($lancamento),
                $this->callback(function (array $data) {
                    $this->assertSame('empresa-new-resolved', $data['empresa_uuid']);
                    $this->assertSame('pessoa-new-resolved', $data['pessoa_uuid']);
                    $this->assertSame('200.00', $data['valor']);
                    $this->assertSame('2025-03-10', $data['data_lancamento']);
                    $this->assertSame('NF-200', $data['documento']);
                    return true;
                }),
                $this->callback(function (array $detalhes) {
                    $this->assertCount(2, $detalhes);
                    $this->assertSame('debito-new-resolved', $detalhes[0]['conta_uuid']);
                    $this->assertSame(LancamentoDetalhado::TIPO_DEBITO, $detalhes[0]['tipo_lancamento_detalhado']);
                    $this->assertSame('credito-new-resolved', $detalhes[1]['conta_uuid']);
                    $this->assertSame(LancamentoDetalhado::TIPO_CREDITO, $detalhes[1]['tipo_lancamento_detalhado']);
                    $this->assertSame('200.00', $detalhes[0]['valor']);
                    $this->assertSame('200.00', $detalhes[1]['valor']);
                    return true;
                })
            )
            ->willReturn($lancamento);

        $action = $this->makeAction($lancamentoRepo, $empresaRepo, $pessoaRepo, $historicoRepo, $planoRepo);

        $result = $action->execute('lanc-uuid', [
            'uuid_pessoa' => 'empresa-new',
            'pessoa_uuid' => 'pessoa-new',
            'valor' => 200,
            'data_lancamento' => '2025-03-10',
            'documento' => 'NF-200',
            'conta_debito_uuid' => 'debito-new',
            'conta_credito_uuid' => 'credito-new',
        ]);

        $this->assertSame(['data' => ['uuid' => 'lanc-uuid']], $result);
    }

    public function test_execute_throws_exception_when_lancamento_missing(): void
    {
        $lancamentoRepo = $this->createMock(LancamentoRepository::class);
        $lancamentoRepo->expects($this->once())
            ->method('findByUuid')
            ->with('unknown')
            ->willReturn(null);

        $action = $this->makeAction(
            $lancamentoRepo,
            $this->createMock(EmpresaRepository::class),
            $this->createMock(PessoaRepository::class),
            $this->createMock(HistoricoRepository::class),
            $this->createMock(PlanoDeContaRepository::class)
        );

        $this->expectException(DomainException::class);
        $action->execute('unknown', []);
    }

    private function makeAction(
        LancamentoRepository $lancamentoRepo,
        EmpresaRepository $empresaRepo,
        PessoaRepository $pessoaRepo,
        HistoricoRepository $historicoRepo,
        PlanoDeContaRepository $planoRepo
    ): UpdateLancamentoAction {
        return new class($lancamentoRepo, $empresaRepo, $pessoaRepo, $historicoRepo, $planoRepo) extends UpdateLancamentoAction {
            protected function formatLancamento(Lancamento $lancamento): array
            {
                return ['uuid' => $lancamento->uuid];
            }
        };
    }

    private function makeLancamentoStub(array $attributes, Collection $detalhes): Lancamento
    {
        $model = new class extends Lancamento {
            public static function bootHasSystemLogs(): void
            {
                // disable logging hooks during isolated unit tests
            }

            protected function createSystemLog(string $operation, ?array $oldValues, ?array $newValues): void
            {
                // no-op
            }

            public function loadMissing($relations)
            {
                return $this;
            }
        };

        foreach ($attributes as $key => $value) {
            $model->{$key} = $value;
        }

        $model->setRelation('detalhes', $detalhes);

        return $model;
    }

    private function makeEmpresa(string $uuid): Empresa
    {
        return $this->hydrateModel(Empresa::class, ['uuid' => $uuid, 'pessoa_uuid' => $uuid]);
    }

    private function makePessoa(string $uuid): Pessoa
    {
        return $this->hydrateModel(Pessoa::class, ['uuid' => $uuid]);
    }

    private function makePlano(string $uuid): PlanoDeContas
    {
        return $this->hydrateModel(PlanoDeContas::class, ['uuid' => $uuid]);
    }

    /**
     * @template T of object
     * @param class-string<T> $class
     * @param array<string, mixed> $attributes
     * @return T
     */
    private function hydrateModel(string $class, array $attributes)
    {
        $model = new $class();
        foreach ($attributes as $key => $value) {
            $model->{$key} = $value;
        }

        return $model;
    }
}
