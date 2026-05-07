<?php

namespace App\Actions\Posto;

use App\Repositories\Posto\ConsultaParcelasBeneficiadoRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ConsultaParcelasBeneficiadoAction
{
    public function __construct(
        private readonly ConsultaParcelasBeneficiadoRepository $repository,
    ) {}

    public function execute(string $postoPessoaUuid, array $filters): array
    {
        $attempts = $this->buildAttempts($filters);

        if ($attempts === []) {
            throw new HttpException(422, 'Todos os campos obrigatorios');
        }

        foreach ($attempts as $attempt) {
            $rows = $this->repository->search($postoPessoaUuid, $attempt);

            if ($rows->isEmpty()) {
                continue;
            }

            return $this->formatResponse($rows, $attempt);
        }

        throw new HttpException(404, 'Nenhum resultado encontrado');
    }

    /**
     * @return array<int, array{type: string, includes_beneficiado: bool, filters: array<string, string>}>
     */
    private function buildAttempts(array $filters): array
    {
        $beneficiado = $this->filled($filters, 'cnpj_cpf_beneficiado');
        $cte = $this->filled($filters, 'cte');
        $transportadora = $this->filled($filters, 'cpf_cnpj_transportadora');
        $placa = $this->filled($filters, 'placa_caminhao');

        $attempts = [];

        if ($beneficiado && $cte && $transportadora && $placa) {
            $attempts[] = [
                'type' => 'beneficiado_cte_transportadora_placa',
                'includes_beneficiado' => true,
                'filters' => [
                    'cnpj_cpf_beneficiado' => (string) $filters['cnpj_cpf_beneficiado'],
                    'cte' => (string) $filters['cte'],
                    'cpf_cnpj_transportadora' => (string) $filters['cpf_cnpj_transportadora'],
                    'placa_caminhao' => (string) $filters['placa_caminhao'],
                ],
            ];
        }

        if ($beneficiado && $transportadora && $placa) {
            $attempts[] = [
                'type' => 'beneficiado_transportadora_placa',
                'includes_beneficiado' => true,
                'filters' => [
                    'cnpj_cpf_beneficiado' => (string) $filters['cnpj_cpf_beneficiado'],
                    'cpf_cnpj_transportadora' => (string) $filters['cpf_cnpj_transportadora'],
                    'placa_caminhao' => (string) $filters['placa_caminhao'],
                ],
            ];
        }

        if ($beneficiado && $cte && $transportadora) {
            $attempts[] = [
                'type' => 'beneficiado_cte_transportadora',
                'includes_beneficiado' => true,
                'filters' => [
                    'cnpj_cpf_beneficiado' => (string) $filters['cnpj_cpf_beneficiado'],
                    'cte' => (string) $filters['cte'],
                    'cpf_cnpj_transportadora' => (string) $filters['cpf_cnpj_transportadora'],
                ],
            ];
        }

        if ($cte && $transportadora && $placa) {
            $attempts[] = [
                'type' => 'transportadora_placa_or_cte_transportadora',
                'includes_beneficiado' => false,
                'filters' => [
                    'cte' => (string) $filters['cte'],
                    'cpf_cnpj_transportadora' => (string) $filters['cpf_cnpj_transportadora'],
                    'placa_caminhao' => (string) $filters['placa_caminhao'],
                ],
            ];
        }

        if ($beneficiado) {
            $attempts[] = [
                'type' => 'beneficiado',
                'includes_beneficiado' => true,
                'filters' => [
                    'cnpj_cpf_beneficiado' => (string) $filters['cnpj_cpf_beneficiado'],
                ],
            ];
        }

        return $attempts;
    }

    /**
     * @param  array{type: string, includes_beneficiado: bool, filters: array<string, string>}  $attempt
     */
    private function formatResponse(Collection $rows, array $attempt): array
    {
        $first = $rows->first();
        $beneficiarios = $rows->map(fn (object $row): string => trim((string) ($row->cnpj_cpf_beneficiado ?? '')).'|'.trim((string) ($row->nome_beneficiado ?? '')))
            ->filter(fn (string $key): bool => $key !== '|')
            ->unique()
            ->values();
        $singleBeneficiario = $beneficiarios->count() === 1 ? explode('|', (string) $beneficiarios->first(), 2) : [null, null];

        $documentos = $rows->groupBy(static fn (object $row): string => (string) $row->lancamento_uuid)
            ->map(function (Collection $documentRows) use ($attempt): array {
                $firstRow = $documentRows->first();

                $documento = [
                    'telefone_beneficiado' => $firstRow->telefone_beneficiado,
                    'cnpj_transportadora' => $firstRow->cpf_cnpj_transportadora,
                    'obs' => $firstRow->obs,
                    'cte' => $firstRow->cte,
                    'placa_caminhao' => $firstRow->placa_caminhao,
                    'id_transportadora' => $firstRow->transportadora_id ?? $firstRow->transportadora_uuid,
                    'razao_social_transportadora' => $firstRow->razao_social_transportadora,
                    'data_declaracao' => $this->formatDateTime($firstRow->data_declaracao),
                    'numero_doc' => $firstRow->numero_doc,
                    'nome_produto' => $this->formatNomeProduto((string) $firstRow->nome_produto),
                    'parcelas' => $documentRows->map(fn (object $row): array => $this->formatParcela($row))
                        ->values()
                        ->all(),
                ];

                if ($attempt['includes_beneficiado']) {
                    $documento['nome_beneficiado'] = $firstRow->nome_beneficiado;
                    $documento['cnpj_cpf_beneficiado'] = $firstRow->cnpj_cpf_beneficiado;
                }

                return $documento;
            })
            ->values()
            ->all();

        $lancarCarta = $attempt['type'] === 'beneficiado';

        if (
            $lancarCarta
            && filled($first?->cpf_cnpj_transportadora)
            && $this->repository->shouldDisableLancarCarta((string) $first->cpf_cnpj_transportadora)
        ) {
            $lancarCarta = false;
        }

        return [
            'cnpj_cpf_beneficiado' => $attempt['includes_beneficiado'] || $beneficiarios->count() === 1 ? $singleBeneficiario[0] : null,
            'nome_beneficiado' => $attempt['includes_beneficiado'] || $beneficiarios->count() === 1 ? $singleBeneficiario[1] : null,
            'documentos' => $documentos,
            'lancar_carta' => $lancarCarta,
        ];
    }

    private function formatParcela(object $row): array
    {
        $valor = blank($row->saldo_residual)
            ? '0'
            : $this->formatDecimal($row->saldo_residual);

        $parcela = [
            'descricao' => $row->descricao,
            'valor' => $valor,
            'situacao' => $this->resolveSituacao($row),
            'liberacao' => $this->formatDateTime($row->liberacao),
            'data_bloqueio' => $this->formatDateTime($row->data_bloqueio),
            'sigla_tipo_doc' => $row->sigla_tipo_doc,
            'id_doc' => (string) $row->lancamento_uuid,
            'id_tipo_documento' => (string) $row->tipo_documento_uuid,
            'id_lancamento' => (string) $row->lancamento_item_uuid,
        ];

        if (! blank($row->saldo_residual) && (float) $row->saldo_residual <= 0) {
            $parcela['erro'] = 'Saldo residual invalido.';
        }

        return $parcela;
    }

    private function resolveSituacao(object $row): string
    {
        if (
            filled($row->data_bloqueio)
            && Carbon::parse($row->data_bloqueio)->isFuture()
        ) {
            return 'BT';
        }

        return (string) $row->status_lancamento_posto;
    }

    private function formatDateTime(mixed $value): ?string
    {
        if (! filled($value)) {
            return null;
        }

        return Carbon::parse($value)->toDateTimeString();
    }

    private function formatDecimal(mixed $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }

    private function formatNomeProduto(string $nomeProduto): string
    {
        return strtoupper(trim($nomeProduto)) === 'DFD' ? 'FRETE DIGITAL' : $nomeProduto;
    }

    private function filled(array $filters, string $key): bool
    {
        return isset($filters[$key]) && trim((string) $filters[$key]) !== '';
    }
}
