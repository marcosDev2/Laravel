<?php

namespace App\Http\Requests\Lancamento\Ciot;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Validator;

class EmitCiotRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $payload = $this->all();

        data_set($payload, 'tipo_produto', strtoupper(trim((string) data_get($payload, 'tipo_produto', ''))));
        data_set($payload, 'documento.tipo', strtoupper(trim((string) data_get($payload, 'documento.tipo', ''))));
        data_set($payload, 'veiculo.placa', strtoupper(trim((string) data_get($payload, 'veiculo.placa', ''))));
        data_set($payload, 'pagamento.beneficiado', strtoupper(trim((string) data_get($payload, 'pagamento.beneficiado', ''))));

        $carretas = [];

        foreach ((array) data_get($payload, 'veiculo.carretas', []) as $carreta) {
            if (! is_array($carreta)) {
                continue;
            }

            $carretas[] = array_merge($carreta, [
                'placa' => strtoupper(trim((string) ($carreta['placa'] ?? ''))),
            ]);
        }

        data_set($payload, 'veiculo.carretas', $carretas);

        $valores = [];

        foreach ((array) data_get($payload, 'pagamento.valores', []) as $valor) {
            if (! is_array($valor)) {
                continue;
            }

            $valores[] = array_merge($valor, [
                'tipo' => strtoupper(trim((string) ($valor['tipo'] ?? ''))),
            ]);
        }

        data_set($payload, 'pagamento.valores', $valores);

        $this->replace($payload);
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tipo_produto' => ['required', 'string', 'max:40'],
            'tipo_viagem' => ['required', 'integer', 'in:1,3'],
            'data_inicio' => ['nullable', 'date_format:Y-m-d'],
            'data_fim' => ['required', 'date_format:Y-m-d'],
            'cpf_cnpj_emitente' => ['required', 'cpf_cnpj'],
            'documento' => ['required', 'array'],
            'documento.tipo' => ['required', 'string', 'max:20'],
            'documento.numero' => ['required', 'regex:/^\d+$/'],
            'documento.serie' => ['required', 'string', 'max:3'],
            'cte' => ['sometimes', 'array'],
            'cte.numero' => ['nullable', 'regex:/^\d+$/'],
            'cte.serie' => ['nullable', 'string', 'max:3'],
            'nfe' => ['sometimes', 'array'],
            'nfe.numero' => ['nullable', 'regex:/^\d+$/'],
            'nfe.serie' => ['nullable', 'string', 'max:3'],
            'mercadoria' => ['nullable', 'array'],
            'mercadoria.ncm' => ['nullable', 'string', 'max:8', 'regex:/^[A-Z0-9]+$/i'],
            'mercadoria.peso_carga' => ['nullable', 'numeric', 'gt:0'],
            'mercadoria.valor' => ['required', 'numeric', 'min:0'],
            'veiculo' => ['required', 'array'],
            'veiculo.placa' => ['required', 'string', 'regex:/^[A-Z]{3}[0-9][A-Z0-9][0-9]{2}$/'],
            'veiculo.rntrc' => ['required', 'regex:/^\d{8,9}$/'],
            'veiculo.carretas' => ['nullable', 'array', 'max:3'],
            'veiculo.carretas.*.placa' => ['required', 'string', 'regex:/^[A-Z]{3}[0-9][A-Z0-9][0-9]{2}$/'],
            'veiculo.carretas.*.rntrc' => ['required', 'regex:/^\d{8,9}$/'],
            'motorista' => ['required', 'array'],
            'motorista.cpf' => ['required', 'regex:/^\d{11}$/'],
            'motorista.nome' => ['required', 'string', 'max:255'],
            'motorista.celular' => ['required', 'string', 'max:12'],
            'contratado' => ['required', 'array'],
            'contratado.cpf_cnpj' => ['required', 'cpf_cnpj'],
            'contratado.nome' => ['required', 'string', 'max:255'],
            'contratado.rntrc' => ['required', 'regex:/^\d{8,9}$/'],
            'contratado.celular' => ['required', 'string', 'max:12'],
            'contratado.categoria' => ['nullable', 'string', 'max:20'],
            'destinatario' => ['nullable', 'array'],
            'destinatario.cpf_cnpj' => ['nullable', 'cpf_cnpj'],
            'destinatario.nome' => ['nullable', 'string', 'max:255'],
            'remetente' => ['nullable', 'array'],
            'remetente.cpf_cnpj' => ['nullable', 'cpf_cnpj'],
            'remetente.nome' => ['nullable', 'string', 'max:255'],
            'tomador' => ['nullable', 'array'],
            'tomador.cpf_cnpj' => ['nullable', 'cpf_cnpj'],
            'tomador.nome' => ['nullable', 'string', 'max:255'],
            'tomador.endereco' => ['nullable', 'string', 'max:255'],
            'tomador.cep' => ['nullable', 'string', 'max:12'],
            'tomador.codigo_municipio' => ['nullable', 'string', 'max:20'],
            'codigo_municipio_origem' => ['nullable', 'regex:/^\d+$/'],
            'codigo_municipio_destino' => ['nullable', 'regex:/^\d+$/'],
            'obs' => ['nullable', 'string'],
            'pagamento' => ['required', 'array'],
            'pagamento.beneficiado' => ['required', 'in:M,P'],
            'pagamento.tolerancia' => ['required', 'numeric', 'min:0'],
            'pagamento.tipo_quebra' => ['required', 'string', 'size:1'],
            'pagamento.valor_frete' => ['required', 'numeric'],
            'pagamento.valor_acrescimo' => ['nullable', 'numeric'],
            'pagamento.gris' => ['required', 'numeric'],
            'pagamento.irrf' => ['required', 'numeric'],
            'pagamento.inss' => ['required', 'numeric'],
            'pagamento.sest' => ['required', 'numeric'],
            'pagamento.taxa' => ['required', 'numeric'],
            'pagamento.outros' => ['required', 'numeric'],
            'pagamento.icms' => ['nullable', 'numeric'],
            'pagamento.valor_pedagio' => ['nullable', 'numeric'],
            'pagamento.valor_estadia' => ['nullable', 'numeric'],
            'pagamento.valor_adiantamentos' => ['nullable', 'numeric'],
            'pagamento.ppt_motorista' => ['required', 'numeric'],
            'pagamento.frete_empresa' => ['nullable', 'numeric'],
            'pagamento.aplicar_quebra' => ['nullable', 'boolean'],
            'pagamento.recalcular_frete' => ['nullable', 'boolean'],
            'pagamento.valores' => ['required', 'array', 'min:1'],
            'pagamento.valores.*.tipo' => ['required', 'string', 'max:20'],
            'pagamento.valores.*.valor' => ['required', 'numeric'],
            'pagamento.valores.*.data_liberacao' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function (Validator $validator): void {
            $tipoViagem = (int) $this->input('tipo_viagem');
            $this->validateTipoViagemRules($validator, $tipoViagem);
            $this->validateParcelas($validator);
            $this->validateFormula($validator);
            $this->validateMunicipios($validator, $tipoViagem);
        });
    }

    private function validateTipoViagemRules(Validator $validator, int $tipoViagem): void
    {
        if ($tipoViagem === 1) {
            foreach ([
                'data_inicio',
                'destinatario.cpf_cnpj',
                'mercadoria.ncm',
                'mercadoria.peso_carga',
                'codigo_municipio_origem',
                'codigo_municipio_destino',
            ] as $field) {
                if (! filled($this->input($field))) {
                    $validator->errors()->add($field, "O campo {$field} e obrigatorio para tipo_viagem = 1.");
                }
            }

            return;
        }

        foreach ([
            'destinatario.cpf_cnpj',
            'codigo_municipio_origem',
            'codigo_municipio_destino',
            'mercadoria.ncm',
            'mercadoria.peso_carga',
            'data_inicio',
        ] as $field) {
            if (filled($this->input($field))) {
                $validator->errors()->add($field, "O campo {$field} e proibido para tipo_viagem = 3.");
            }
        }

        $categoria = mb_strtoupper(trim((string) $this->input('contratado.categoria', '')));

        if (! $this->isCategoriaTipo3Valida($categoria)) {
            $validator->errors()->add(
                'contratado.categoria',
                'O contratado precisa ser TAC ou ETC equiparada a TAC.'
            );
        }
    }

    private function validateParcelas(Validator $validator): void
    {
        $tipos = collect($this->input('pagamento.valores', []))
            ->filter(static fn (mixed $item) => is_array($item))
            ->map(static fn (array $item) => strtoupper(trim((string) ($item['tipo'] ?? ''))))
            ->filter();

        if ($tipos->count() !== $tipos->unique()->count()) {
            $validator->errors()->add('pagamento.valores', "Campo 'pagamento.valores.tipo' esta duplicado.");
        }

        if (! $tipos->contains('SD')) {
            $validator->errors()->add('pagamento.valores', "No campo 'pagamento.valores.tipo' e obrigatorio ter pelo menos 1 SD.");
        }

        $tiposEncontrados = DB::table('faturamento.tipo_documento')
            ->whereIn(DB::raw('upper(sigla)'), $tipos->unique()->all())
            ->count();

        if ($tiposEncontrados !== $tipos->unique()->count()) {
            $validator->errors()->add('pagamento.valores', 'Tipo de documento invalido em pagamento.valores.');
        }
    }

    private function validateFormula(Validator $validator): void
    {
        $parcelas = collect($this->input('pagamento.valores', []))
            ->filter(static fn (mixed $item) => is_array($item))
            ->sum(static fn (array $item) => (float) ($item['valor'] ?? 0));

        $expected = round(
            (float) $this->input('pagamento.valor_frete', 0)
            + (float) $this->input('pagamento.valor_acrescimo', 0)
            - (
                (float) $this->input('pagamento.gris', 0)
                + (float) $this->input('pagamento.irrf', 0)
                + (float) $this->input('pagamento.inss', 0)
                + (float) $this->input('pagamento.sest', 0)
                + (float) $this->input('pagamento.taxa', 0)
                + (float) $this->input('pagamento.outros', 0)
                + (float) $this->input('pagamento.icms', 0)
            ),
            2
        );

        if (round((float) $parcelas, 2) !== $expected) {
            $validator->errors()->add('pagamento.valores', 'Os valores de frete não estão corretos1.');
        }
    }

    private function validateMunicipios(Validator $validator, int $tipoViagem): void
    {
        if ($tipoViagem !== 1) {
            return;
        }

        foreach ([
            'codigo_municipio_origem',
            'codigo_municipio_destino',
        ] as $field) {
            $value = $this->input($field);

            if (! filled($value)) {
                continue;
            }

            $exists = DB::table('public.cidades')
                ->where('ibge_cod', (int) $value)
                ->whereNull('deleted_at')
                ->exists();

            if (! $exists) {
                $validator->errors()->add($field, 'Codigo de municipio nao encontrado.');
            }
        }
    }

    private function isCategoriaTipo3Valida(string $categoria): bool
    {
        if ($categoria === 'TAC') {
            return true;
        }

        return str_contains($categoria, 'EQUIPAR') && str_contains($categoria, 'TAC');
    }
}
