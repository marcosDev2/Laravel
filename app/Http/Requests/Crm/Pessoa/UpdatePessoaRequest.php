<?php

namespace App\Http\Requests\Crm\Pessoa;

use App\Http\Requests\Crm\Pessoa\Concerns\ValidatesTransportadoraTipo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdatePessoaRequest extends FormRequest
{
    use ValidatesTransportadoraTipo;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Dados principais
            'nome' => ['sometimes', 'string', 'max:255'],
            'cpf_cnpj' => [
                'nullable', 
                'string', 
                'max:18', 
                Rule::unique('pessoa', 'cpf_cnpj')->ignore($this->route('uuid'), 'uuid'),
            ],
            'ruc' => ['nullable', 'string', 'max:20'],
            'pf_pj' => ['sometimes', 'in:PF,PJ'],
            'internacional' => ['boolean'],
            'ativo' => ['boolean'],
            
            // Tipos (flags)
            'frota' => ['boolean'],
            'motorista' => ['boolean'],
            'transportadora' => ['boolean'],
            'posto' => ['boolean'],
            'prospect' => ['boolean'],
            'socio' => ['boolean'],
            'empresa' => ['boolean'],
            
            // Cliente (boolean ou objeto com categoria financeira)
            'cliente' => ['nullable'],
            'cliente.financeiro_categoria_uuid' => ['nullable', 'exists:financeiro_categoria,uuid'],
            
            // Fornecedor (boolean ou objeto com categoria financeira)
            'fornecedor' => ['nullable'],
            'fornecedor.financeiro_categoria_uuid' => ['nullable', 'exists:financeiro_categoria,uuid'],
            
            // Relacionamentos (aceita UUIDs no payload)
            'grupo_empresarial_uuid' => ['nullable', 'exists:grupo_empresarial,uuid'],
            'classificacao_uuid' => ['nullable', 'exists:classificacao,uuid'],
            'regiao_uuid' => ['nullable', 'exists:regiao,uuid'],
            
            // Pessoa Física
            'pessoa_fisica' => ['nullable', 'array'],
            'pessoa_fisica.rg' => ['nullable', 'string', 'max:20'],
            'pessoa_fisica.orgao_emissor' => ['nullable', 'string', 'max:20'],
            'pessoa_fisica.data_emissao' => ['nullable', 'date'],
            'pessoa_fisica.data_nascimento' => ['nullable', 'date'],
            
            // Pessoa Jurídica
            'pessoa_juridica' => ['nullable', 'array'],
            'pessoa_juridica.nome_fantasia' => ['nullable', 'string', 'max:255'],
            'pessoa_juridica.ie' => ['nullable', 'string', 'max:20'],
            'pessoa_juridica.im' => ['nullable', 'string', 'max:20'],
            'pessoa_juridica.enquadramento_fiscal' => ['nullable', 'string', 'max:50'],
            'pessoa_juridica.data_fundacao' => ['nullable', 'date'],
            'pessoa_juridica.cnae' => ['nullable', 'string', 'max:20'],
            'pessoa_juridica.capital_social' => ['nullable', 'numeric', 'min:0'],
            
            // Pessoa Posto
            'pessoa_posto' => ['nullable', 'array'],
            'pessoa_posto.bandeira_uuid' => ['nullable', 'exists:bandeira,uuid'],
            'pessoa_posto.rede_uuid' => ['nullable', 'exists:rede,uuid'],
            
            // Pessoa Transportadora
            'pessoa_transportadora' => ['nullable', 'array'],
            'pessoa_transportadora.tms_uuid' => ['nullable', 'exists:tms,uuid'],
            'pessoa_transportadora.rntrc' => ['nullable', 'string', 'max:20'],
            'pessoa_transportadora.separar_fatura' => ['boolean'],
            'pessoa_transportadora.enviar_protocolo' => ['boolean'],
            'pessoa_transportadora.tipo_validacao_link' => ['boolean'],
            'pessoa_transportadora.tipo_validacao_telefone' => ['boolean'],
            'pessoa_transportadora.tipo_validacao_email' => ['boolean'],
            'pessoa_transportadora.validacao_link' => ['nullable', 'string', 'max:255'],
            'pessoa_transportadora.validacao_telefone' => ['nullable', 'string', 'max:50'],
            'pessoa_transportadora.validacao_email' => ['nullable', 'string', 'max:255'],
            
            // Pessoa Motorista
            'pessoa_motorista' => ['nullable', 'array'],
            'pessoa_motorista.cnh' => ['nullable', 'string', 'max:20'],
            'pessoa_motorista.cnh_validade' => ['nullable', 'date'],
            'pessoa_motorista.toxicologico_validade' => ['nullable', 'date'],
            
            // Pessoa Sócio (especialização - apenas indica que a pessoa é um sócio)
            'pessoa_socio' => ['nullable', 'array'],
            
            // Endereços
            'enderecos' => ['nullable', 'array'],
            'enderecos.*.uuid' => ['nullable', 'string'],
            'enderecos.*.tipo' => ['required', 'string', 'max:50'],
            'enderecos.*.cep' => ['nullable', 'string', 'max:10'],
            'enderecos.*.estado_uuid' => ['nullable', 'exists:estados,uuid'],
            'enderecos.*.cidade_uuid' => ['nullable', 'exists:cidades,uuid'],
            'enderecos.*.logradouro' => ['nullable', 'string', 'max:255'],
            'enderecos.*.numero' => ['nullable', 'string', 'max:20'],
            'enderecos.*.complemento' => ['nullable', 'string', 'max:100'],
            'enderecos.*.bairro' => ['nullable', 'string', 'max:100'],
            'enderecos.*.latitude' => ['nullable', 'numeric'],
            'enderecos.*.longitude' => ['nullable', 'numeric'],
            'enderecos.*.principal' => ['boolean'],
            
            'enderecos_deleted_uuids' => ['nullable', 'array'],
            'enderecos_deleted_uuids.*' => ['string', 'uuid'],
            
            // Telefones
            'telefones' => ['nullable', 'array'],
            'telefones.*.uuid' => ['nullable', 'string'],
            'telefones.*.tipo' => ['required', 'string', 'max:50'],
            'telefones.*.telefone' => ['required', 'string', 'max:20'],
            
            'telefones_deleted_uuids' => ['nullable', 'array'],
            'telefones_deleted_uuids.*' => ['string', 'uuid'],
            
            // Emails
            'emails' => ['nullable', 'array'],
            'emails.*.uuid' => ['nullable', 'string'],
            'emails.*.tipo' => ['required', 'string', 'max:50'],
            'emails.*.email' => ['required', 'email', 'max:255'],
            
            'emails_deleted_uuids' => ['nullable', 'array'],
            'emails_deleted_uuids.*' => ['string', 'uuid'],
            
            // Contatos
            'contatos' => ['nullable', 'array'],
            'contatos.*.uuid' => ['nullable', 'string'],
            'contatos.*.nome' => ['required', 'string', 'max:255'],
            'contatos.*.ramal' => ['nullable', 'string', 'max:10'],
            'contatos.*.telefone_celular' => ['nullable', 'string', 'max:20'],
            'contatos.*.email' => ['nullable', 'email', 'max:255'],
            'contatos.*.departamento_funcao' => ['nullable', 'string', 'max:100'],
            
            'contatos_deleted_uuids' => ['nullable', 'array'],
            'contatos_deleted_uuids.*' => ['string', 'uuid'],
            
            // Dados Bancários
            'dados_bancarios' => ['nullable', 'array'],
            'dados_bancarios.*.uuid' => ['nullable', 'string'],
            'dados_bancarios.*.banco_uuid' => ['required', 'exists:banco,uuid'],
            'dados_bancarios.*.agencia' => ['required', 'string', 'max:20'],
            'dados_bancarios.*.conta' => ['required', 'string', 'max:20'],
            'dados_bancarios.*.tipo_conta' => ['required', 'string', 'max:20'],
            'dados_bancarios.*.principal' => ['boolean'],
            'dados_bancarios.*.ativo' => ['boolean'],
            
            'dados_bancarios_deleted_uuids' => ['nullable', 'array'],
            'dados_bancarios_deleted_uuids.*' => ['string', 'uuid'],
            
            // Vínculos de Sócios (quando PJ - sincronizar sócios)
            'vinculos_socios' => ['nullable', 'array'],
            'vinculos_socios.*.uuid' => ['nullable', 'string'],
            'vinculos_socios.*.pessoa_uuid' => ['required', 'exists:pessoa,uuid'],
            'vinculos_socios.*.qualificacao_socio_uuid' => ['nullable', 'exists:qualificacao_socio,uuid'],
            'vinculos_socios.*.cota' => ['nullable', 'numeric', 'min:0', 'max:100'],
            
            'vinculos_socios_deleted_uuids' => ['nullable', 'array'],
            'vinculos_socios_deleted_uuids.*' => ['string', 'uuid'],
        ];
    }

    public function messages(): array
    {
        return [
            'nome.max' => 'O nome não pode ter mais de 255 caracteres.',
            'cpf_cnpj.unique' => 'Já existe uma pessoa com este CPF/CNPJ.',
            'pf_pj.in' => 'O tipo deve ser PF ou PJ.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $this->validateTransportadoraTipo($validator);
    }
}
