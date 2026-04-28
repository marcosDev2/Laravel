<?php

namespace App\Http\Requests\Lancamento\IntegracaoAcesso;

use App\Actions\Lancamento\Support\IntegracaoAcessoProdutoPreset;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Validator;

abstract class IntegracaoAcessoRequest extends FormRequest
{
    private bool $currentAcessoLoaded = false;

    private ?object $currentAcessoCache = null;

    protected function prepareForValidation(): void
    {
        $payload = $this->all();

        if (! array_key_exists('pessoa_uuid', $payload) && array_key_exists('transportadora_uuid', $payload)) {
            $payload['pessoa_uuid'] = $payload['transportadora_uuid'];
        }

        if (! array_key_exists('emitente_uuids', $payload) && array_key_exists('emitente_pessoa_uuids', $payload)) {
            $payload['emitente_uuids'] = $payload['emitente_pessoa_uuids'];
        }

        if (array_key_exists('produto_codigo', $payload)) {
            $payload['produto_codigo'] = strtoupper(trim((string) $payload['produto_codigo']));
        }

        if (is_array($payload['parametros'] ?? null) && array_key_exists('contratante_rntrc', $payload['parametros'])) {
            $payload['parametros']['contratante_rntrc'] = preg_replace(
                '/\D/',
                '',
                (string) $payload['parametros']['contratante_rntrc']
            );
        }

        $this->replace($payload);
    }

    public function authorize(): bool
    {
        return true;
    }

    public function messages(): array
    {
        return [
            'pessoa_uuid.required' => 'Informe a transportadora responsavel pela credencial de integracao.',
            'pessoa_uuid.uuid' => 'A transportadora informada deve ser um UUID valido.',
            'pessoa_uuid.exists' => 'A transportadora informada nao foi encontrada.',
            'produto_codigo.required' => 'Informe o codigo do produto vinculado a credencial de integracao.',
            'produto_codigo.string' => 'O codigo do produto deve ser enviado como texto.',
            'produto_codigo.max' => 'O codigo do produto deve ter no maximo 80 caracteres.',
            'produto_codigo.exists' => 'O produto informado nao foi encontrado ou nao esta ativo.',
            'emitente_uuids.required' => 'Informe o emitente autorizado para esta credencial de integracao.',
            'emitente_uuids.array' => 'Os emitentes devem ser enviados em formato de lista.',
            'emitente_uuids.size' => 'Somente um emitente e permitido por produto e transportadora.',
            'emitente_uuids.*.required' => 'Cada emitente informado precisa ter um UUID.',
            'emitente_uuids.*.uuid' => 'Cada emitente informado deve ser um UUID valido.',
            'emitente_uuids.*.distinct' => 'Nao e permitido repetir o mesmo emitente na lista.',
            'emitente_uuids.*.exists' => 'O emitente informado nao foi encontrado.',
            'parametros.required' => 'Os parametros da integracao sao obrigatorios.',
            'parametros.array' => 'Os parametros da integracao devem ser enviados em formato de objeto.',
            'ativo.boolean' => 'O campo ativo deve ser verdadeiro ou falso.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $this->validateImmutableFields($validator);
            $this->validateSupportedProduct($validator);
            $this->validateProdutoParametros($validator);
        });
    }

    private function validateImmutableFields(Validator $validator): void
    {
        $currentAcesso = $this->currentAcesso();

        if ($currentAcesso === null) {
            return;
        }

        if (
            $this->has('pessoa_uuid')
            && filled($this->input('pessoa_uuid'))
            && (string) $this->input('pessoa_uuid') !== (string) $currentAcesso->pessoa_uuid
        ) {
            $validator->errors()->add('pessoa_uuid', 'Nao e permitido alterar a transportadora da credencial apos o cadastro.');
        }

        if (! $this->has('produto_codigo') || ! filled($this->input('produto_codigo'))) {
            return;
        }

        $produtoCodigo = IntegracaoAcessoProdutoPreset::normalize((string) $this->input('produto_codigo'));

        if ($produtoCodigo !== (string) $currentAcesso->produto_codigo) {
            $validator->errors()->add('produto_codigo', 'Nao e permitido alterar o produto da credencial apos o cadastro.');
        }
    }

    private function validateSupportedProduct(Validator $validator): void
    {
        $produtoCodigo = $this->resolvedProductCode();

        if ($produtoCodigo === null || $produtoCodigo === '') {
            return;
        }

        $currentAcesso = $this->currentAcesso();

        if (
            $currentAcesso !== null
            && $this->has('produto_codigo')
            && filled($this->input('produto_codigo'))
            && $produtoCodigo !== (string) $currentAcesso->produto_codigo
        ) {
            return;
        }

        if (IntegracaoAcessoProdutoPreset::forCodigo($produtoCodigo) === null) {
            $validator->errors()->add('produto_codigo', 'O produto informado nao e suportado para cadastro de credenciais de integracao.');
        }
    }

    private function validateProdutoParametros(Validator $validator): void
    {
        $produtoCodigo = $this->resolvedProductCode();
        $currentAcesso = $this->currentAcesso();

        if (
            $currentAcesso !== null
            && $this->has('produto_codigo')
            && filled($this->input('produto_codigo'))
            && $produtoCodigo !== (string) $currentAcesso->produto_codigo
        ) {
            $produtoCodigo = (string) $currentAcesso->produto_codigo;
        }

        if ($produtoCodigo !== 'CIOT') {
            return;
        }

        $parametros = $this->input('parametros');

        if (! is_array($parametros)) {
            return;
        }

        $contratanteRntrc = data_get($parametros, 'contratante_rntrc');

        if (! filled($contratanteRntrc)) {
            $validator->errors()->add('parametros.contratante_rntrc', 'Informe o parametro contratante_rntrc para integrar o produto CIOT.');

            return;
        }

        if (! preg_match('/^\d{8,9}$/', (string) $contratanteRntrc)) {
            $validator->errors()->add('parametros.contratante_rntrc', 'O parametro contratante_rntrc deve conter 8 ou 9 digitos numericos.');
        }
    }

    private function resolvedProductCode(): ?string
    {
        if ($this->has('produto_codigo') && filled($this->input('produto_codigo'))) {
            return IntegracaoAcessoProdutoPreset::normalize((string) $this->input('produto_codigo'));
        }

        return $this->currentAcesso()?->produto_codigo;
    }

    private function currentAcesso(): ?object
    {
        if ($this->currentAcessoLoaded) {
            return $this->currentAcessoCache;
        }

        $this->currentAcessoLoaded = true;

        $uuid = (string) $this->route('uuid');

        if ($uuid === '') {
            return null;
        }

        $acesso = DB::table('lancamento.integracao_acesso as acesso')
            ->leftJoin('comercial.produto_servicos as produto', 'produto.uuid', '=', 'acesso.produto_uuid')
            ->select([
                'acesso.uuid',
                'acesso.pessoa_uuid',
                DB::raw('upper(produto.codigo) as produto_codigo'),
            ])
            ->where('acesso.uuid', $uuid)
            ->first();

        $this->currentAcessoCache = $acesso ?: null;

        return $this->currentAcessoCache;
    }
}
