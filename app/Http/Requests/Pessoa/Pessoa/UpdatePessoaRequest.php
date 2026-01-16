<?php

namespace App\Http\Requests\Pessoa\Pessoa;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePessoaRequest extends FormRequest
{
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
            'cliente' => ['boolean'],
            'fornecedor' => ['boolean'],
            'frota' => ['boolean'],
            'motorista' => ['boolean'],
            'transportadora' => ['boolean'],
            'posto' => ['boolean'],
            'prospect' => ['boolean'],
            'socio' => ['boolean'],
            
            // Relacionamentos
            'grupo_empresarial_id' => ['nullable', 'exists:grupo_empresarial,id'],
            'classificacao_id' => ['nullable', 'exists:classificacao,id'],
            'regiao_id' => ['nullable', 'exists:regiao,id'],
            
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
            
            // Pessoa Posto
            'pessoa_posto' => ['nullable', 'array'],
            'pessoa_posto.bandeira_id' => ['nullable', 'exists:bandeira,id'],
            'pessoa_posto.rede_id' => ['nullable', 'exists:rede,id'],
            
            // Pessoa Transportadora
            'pessoa_transportadora' => ['nullable', 'array'],
            'pessoa_transportadora.tms_id' => ['nullable', 'exists:tms,id'],
            'pessoa_transportadora.rntrc' => ['nullable', 'string', 'max:20'],
            'pessoa_transportadora.separar_fatura' => ['boolean'],
            'pessoa_transportadora.enviar_protocolo' => ['boolean'],
            
            // Pessoa Motorista
            'pessoa_motorista' => ['nullable', 'array'],
            'pessoa_motorista.cnh' => ['nullable', 'string', 'max:20'],
            'pessoa_motorista.cnh_validade' => ['nullable', 'date'],
            'pessoa_motorista.toxicologico_validade' => ['nullable', 'date'],
            
            // Pessoa Sócio
            'pessoa_socio' => ['nullable', 'array'],
            'pessoa_socio.pessoa_juridica_id' => ['nullable', 'exists:pessoa,id'],
            'pessoa_socio.qualificacao_socio_id' => ['nullable', 'exists:qualificacao_socio,id'],
            'pessoa_socio.cota' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'pessoa_socio.qsa' => ['nullable', 'string', 'max:10'],
            
            // Endereços
            'enderecos' => ['nullable', 'array'],
            'enderecos.*.uuid' => ['nullable', 'string'],
            'enderecos.*.tipo' => ['required', 'string', 'max:50'],
            'enderecos.*.cep' => ['nullable', 'string', 'max:10'],
            'enderecos.*.uf' => ['nullable', 'string', 'max:2'],
            'enderecos.*.cidade' => ['nullable', 'string', 'max:100'],
            'enderecos.*.logradouro' => ['nullable', 'string', 'max:255'],
            'enderecos.*.numero' => ['nullable', 'string', 'max:20'],
            'enderecos.*.complemento' => ['nullable', 'string', 'max:100'],
            'enderecos.*.bairro' => ['nullable', 'string', 'max:100'],
            'enderecos.*.latitude' => ['nullable', 'numeric'],
            'enderecos.*.longitude' => ['nullable', 'numeric'],
            
            // Telefones
            'telefones' => ['nullable', 'array'],
            'telefones.*.uuid' => ['nullable', 'string'],
            'telefones.*.tipo' => ['required', 'string', 'max:50'],
            'telefones.*.telefone' => ['required', 'string', 'max:20'],
            
            // Emails
            'emails' => ['nullable', 'array'],
            'emails.*.uuid' => ['nullable', 'string'],
            'emails.*.tipo' => ['required', 'string', 'max:50'],
            'emails.*.email' => ['required', 'email', 'max:255'],
            
            // Contatos
            'contatos' => ['nullable', 'array'],
            'contatos.*.uuid' => ['nullable', 'string'],
            'contatos.*.nome' => ['required', 'string', 'max:255'],
            'contatos.*.ramal' => ['nullable', 'string', 'max:10'],
            'contatos.*.telefone_celular' => ['nullable', 'string', 'max:20'],
            'contatos.*.email' => ['nullable', 'email', 'max:255'],
            'contatos.*.departamento_funcao' => ['nullable', 'string', 'max:100'],
            
            // Dados Bancários
            'dados_bancarios' => ['nullable', 'array'],
            'dados_bancarios.*.uuid' => ['nullable', 'string'],
            'dados_bancarios.*.banco_id' => ['required', 'exists:banco,id'],
            'dados_bancarios.*.agencia' => ['required', 'string', 'max:20'],
            'dados_bancarios.*.conta' => ['required', 'string', 'max:20'],
            'dados_bancarios.*.tipo_conta' => ['required', 'string', 'max:20'],
            'dados_bancarios.*.principal' => ['boolean'],
            'dados_bancarios.*.ativo' => ['boolean'],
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
}
