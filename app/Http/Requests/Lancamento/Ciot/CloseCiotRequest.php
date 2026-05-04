<?php

namespace App\Http\Requests\Lancamento\Ciot;

use App\DTOs\Lancamento\Ciot\CiotAuthContext;
use App\Http\Middleware\IntegracaoAcessoAuthenticate;
use App\Repositories\Lancamento\Ciot\CiotRepository;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CloseCiotRequest extends FormRequest
{
    /**
     * @var array<string, mixed>|null
     */
    private ?array $resolvedCiot = null;

    private bool $ciotResolved = false;

    protected function prepareForValidation(): void
    {
        $payload = $this->all();

        if (array_key_exists('peso_carga_total', $payload)) {
            $payload['peso_carga_total'] = is_string($payload['peso_carga_total'])
                ? trim($payload['peso_carga_total'])
                : $payload['peso_carga_total'];
        }

        $rotas = data_get($payload, 'rotas');

        if (is_array($rotas)) {
            $payload['rotas'] = array_map(function (mixed $rota): mixed {
                if (! is_array($rota)) {
                    return $rota;
                }

                return [
                    'codigo_municipio_origem' => trim((string) ($rota['codigo_municipio_origem'] ?? '')),
                    'codigo_municipio_destino' => trim((string) ($rota['codigo_municipio_destino'] ?? '')),
                    'codigo_natureza_carga' => strtoupper(trim((string) ($rota['codigo_natureza_carga'] ?? ''))),
                    'peso_carga' => is_string($rota['peso_carga'] ?? null) ? trim((string) $rota['peso_carga']) : ($rota['peso_carga'] ?? null),
                    'quantidade_viagens' => is_string($rota['quantidade_viagens'] ?? null) ? trim((string) $rota['quantidade_viagens']) : ($rota['quantidade_viagens'] ?? null),
                ];
            }, $rotas);
        }

        $this->replace($payload);
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tipoViagem = $this->resolvedTipoViagem();

        return [
            'peso_carga_total' => [
                'nullable',
                'numeric',
                'gt:0',
                Rule::requiredIf($tipoViagem === 1),
                Rule::prohibitedIf($tipoViagem === 3),
            ],
            'rotas' => [
                'nullable',
                'array',
                'min:1',
                Rule::requiredIf($tipoViagem === 3),
                Rule::prohibitedIf($tipoViagem === 1),
            ],
            'rotas.*.codigo_municipio_origem' => [
                'nullable',
                'string',
                'size:7',
                Rule::requiredIf($tipoViagem === 3),
                Rule::exists('cidades', 'ibge_cod')->where(static function ($query): void {
                    $query->whereNull('deleted_at');
                }),
            ],
            'rotas.*.codigo_municipio_destino' => [
                'nullable',
                'string',
                'size:7',
                Rule::requiredIf($tipoViagem === 3),
                Rule::exists('cidades', 'ibge_cod')->where(static function ($query): void {
                    $query->whereNull('deleted_at');
                }),
            ],
            'rotas.*.codigo_natureza_carga' => [
                'nullable',
                'string',
                'min:1',
                'max:8',
                'regex:/^[A-Z0-9]+$/i',
                Rule::requiredIf($tipoViagem === 3),
            ],
            'rotas.*.peso_carga' => [
                'nullable',
                'numeric',
                'gt:0',
                Rule::requiredIf($tipoViagem === 3),
            ],
            'rotas.*.quantidade_viagens' => [
                'nullable',
                'integer',
                'gt:0',
                Rule::requiredIf($tipoViagem === 3),
            ],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resolveCiot(): ?array
    {
        if ($this->ciotResolved) {
            return $this->resolvedCiot;
        }

        $this->ciotResolved = true;

        $context = $this->attributes->get(IntegracaoAcessoAuthenticate::REQUEST_ATTRIBUTE);
        $ciotNumero = trim((string) $this->route('ciot_numero', ''));

        if (! $context instanceof CiotAuthContext || $ciotNumero === '') {
            return null;
        }

        $this->resolvedCiot = app(CiotRepository::class)->findForCloseByCiotNumero(
            $ciotNumero,
            $context->contratanteTransportadoraUuid
        );

        return $this->resolvedCiot;
    }

    private function resolvedTipoViagem(): ?int
    {
        $ciot = $this->resolveCiot();

        if (! is_array($ciot)) {
            return null;
        }

        return isset($ciot['tipo_viagem']) ? (int) $ciot['tipo_viagem'] : null;
    }
}
