<?php

namespace App\Services\Lancamento\Ciot\Support;

use App\DTOs\Lancamento\Ciot\CiotAuthContext;
use App\DTOs\Lancamento\Ciot\CiotRequestData;
use Illuminate\Support\Carbon;

class AnttPayloadMapper
{
    /**
     * @return array<string, mixed>
     */
    public function mapConsultarSituacaoTransportador(CiotRequestData $data, CiotAuthContext $context): array
    {
        return [
            'CpfCnpjInteressado' => $this->normalizeCpfCnpj($context->contratanteCpfCnpj),
            'CpfCnpjTransportador' => $this->normalizeCpfCnpj($data->contratado['cpf_cnpj'] ?? null),
            'RNTRCTransportador' => $this->normalizeRntrc($data->contratado['rntrc'] ?? null),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function mapConsultarFrotaTransportador(CiotRequestData $data, CiotAuthContext $context): array
    {
        return [
            'CpfCnpjInteressado' => $this->normalizeCpfCnpj($context->contratanteCpfCnpj),
            'CpfCnpjTransportador' => $this->normalizeCpfCnpj($data->contratado['cpf_cnpj'] ?? null),
            'RNTRCTransportador' => $this->normalizeRntrc($data->contratado['rntrc'] ?? null),
            'Placas' => array_values(array_map(
                fn (array $veiculo) => $veiculo['Placa'],
                $this->mapVeiculos($data)
            )),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function mapDeclaracaoOperacaoTransporte(
        CiotRequestData $data,
        CiotAuthContext $context,
        string $codigoIdentificacaoOperacao,
        ?string $dataDeclaracao = null,
    ): array {
        $pesoCarga = $this->normalizeWeight($data->mercadoria['peso_carga'] ?? null);
        $ncm = filled($data->mercadoria['ncm'] ?? null)
            ? strtoupper(substr(trim((string) $data->mercadoria['ncm']), 0, 4))
            : null;

        return [
            'CpfCnpjContratado' => $this->normalizeCpfCnpj($data->contratado['cpf_cnpj'] ?? null),
            'RNTRCContratado' => $this->normalizeRntrc($data->contratado['rntrc'] ?? null),
            'FlagContingencia' => 'false',
            'Veiculos' => $this->mapVeiculos($data),
            'CodigoIdentificacaoOperacao' => $codigoIdentificacaoOperacao,
            'CpfCnpjContratante' => $this->normalizeCpfCnpj($context->contratanteCpfCnpj),
            'CpfCnpjDestinatario' => $this->normalizeCpfCnpj($data->destinatario['cpf_cnpj'] ?? null),
            'CodigoMunicipioOrigem' => $data->codigoMunicipioOrigem,
            'CodigoMunicipioDestino' => $data->codigoMunicipioDestino,
            'CodigoNaturezaCarga' => $ncm,
            'PesoCarga' => $pesoCarga,
            'PesoCargaTotal' => $pesoCarga,
            'ValorFrete' => $this->normalizeMoney($data->pagamento['valor_frete'] ?? null),
            'FlagCliente' => 'false',
            'DataInicioViagem' => $data->dataInicio,
            'DataFimViagem' => $data->dataFim,
            'DataDeclaracaoTransporte' => $dataDeclaracao ?? Carbon::now('America/Sao_Paulo')->format('Y-m-d H:i:s'),
            'TipoViagem' => $data->tipoViagem,
            'RNTRCContratante' => $data->tipoViagem === 3 ? $this->normalizeRntrc($context->contratanteRntrc) : null,
            'QuantidadeTarifas' => 0,
            'ValorTarifas' => 0,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function mapCancelamentoOperacaoTransporte(string $ciotNumero, string $motivo): array
    {
        return [
            'CodigoIdentificacaoOperacao' => trim($ciotNumero),
            'MotivoCancelamento' => trim($motivo),
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function mapEncerramentoOperacaoTransporte(string $ciotNumero, int $tipoViagem, array $payload): array
    {
        $base = [
            'CodigoIdentificacaoOperacao' => trim($ciotNumero),
        ];

        if ($tipoViagem === 3) {
            $base['Rotas'] = array_values(array_map(function (array $rota): array {
                return [
                    'CodigoMunicipioOrigem' => $this->normalizeMunicipioCodigo($rota['codigo_municipio_origem'] ?? null),
                    'CodigoMunicipioDestino' => $this->normalizeMunicipioCodigo($rota['codigo_municipio_destino'] ?? null),
                    'CodigoNaturezaCarga' => $this->normalizeNaturezaCarga($rota['codigo_natureza_carga'] ?? null),
                    'PesoCarga' => $this->normalizeWeight($rota['peso_carga'] ?? null),
                    'QuantidadeViagens' => $this->normalizeInteger($rota['quantidade_viagens'] ?? null),
                ];
            }, $payload['rotas'] ?? []));

            return $base;
        }

        $base['PesoCargaTotal'] = $this->normalizeWeight($payload['peso_carga_total'] ?? null);

        return $base;
    }

    /**
     * @return array<int, array{Placa:string,RNTRC:?string}>
     */
    private function mapVeiculos(CiotRequestData $data): array
    {
        $veiculos = [[
            'Placa' => $this->normalizePlaca($data->veiculo['placa'] ?? null),
            'RNTRC' => $this->normalizeRntrc($data->veiculo['rntrc'] ?? null),
        ]];

        foreach ($data->carretas as $carreta) {
            $veiculos[] = [
                'Placa' => $this->normalizePlaca($carreta['placa'] ?? null),
                'RNTRC' => $this->normalizeRntrc($carreta['rntrc'] ?? null),
            ];
        }

        return $veiculos;
    }

    private function normalizeCpfCnpj(mixed $value): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $value);

        return $digits !== '' ? $digits : null;
    }

    private function normalizeRntrc(mixed $value): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $value);

        return $digits !== '' ? $digits : null;
    }

    private function normalizePlaca(mixed $value): string
    {
        return strtoupper(trim((string) $value));
    }

    private function normalizeWeight(mixed $value): ?float
    {
        return is_numeric($value) ? round((float) $value, 2) : null;
    }

    private function normalizeMoney(mixed $value): ?float
    {
        return is_numeric($value) ? round((float) $value, 2) : null;
    }

    private function normalizeMunicipioCodigo(mixed $value): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $value);

        return $digits !== '' ? $digits : null;
    }

    private function normalizeNaturezaCarga(mixed $value): ?string
    {
        $normalized = strtoupper(trim((string) $value));

        return $normalized !== '' ? substr($normalized, 0, 8) : null;
    }

    private function normalizeInteger(mixed $value): ?int
    {
        return is_numeric($value) ? (int) $value : null;
    }
}
