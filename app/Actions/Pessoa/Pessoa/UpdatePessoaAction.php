<?php

namespace App\Actions\Pessoa\Pessoa;

use App\Models\Pessoa\Pessoa;
use App\Repositories\Pessoa\Pessoa\PessoaRepository;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UpdatePessoaAction
{
    public function __construct(
        private PessoaRepository $repo
    ) {}

    public function execute(string $uuid, array $data): Pessoa
    {
        $pessoa = $this->repo->findByUuidOrFail($uuid);

        // Validações de unicidade
        if (!empty($data['cpf_cnpj']) && $this->repo->existsByCpfCnpj($data['cpf_cnpj'], $pessoa->id)) {
            throw new DomainException('Já existe uma pessoa com este CPF/CNPJ.');
        }

        if (!empty($data['ruc']) && $this->repo->existsByRuc($data['ruc'], $pessoa->id)) {
            throw new DomainException('Já existe uma pessoa com este RUC.');
        }

        return DB::transaction(function () use ($pessoa, $data) {
            // Atualizar dados principais
            $pessoaData = array_filter([
                'internacional' => $data['internacional'] ?? null,
                'ruc' => $data['ruc'] ?? null,
                'cpf_cnpj' => $data['cpf_cnpj'] ?? null,
                'pf_pj' => $data['pf_pj'] ?? null,
                'nome' => $data['nome'] ?? null,
                'cliente' => $data['cliente'] ?? null,
                'fornecedor' => $data['fornecedor'] ?? null,
                'frota' => $data['frota'] ?? null,
                'motorista' => $data['motorista'] ?? null,
                'transportadora' => $data['transportadora'] ?? null,
                'posto' => $data['posto'] ?? null,
                'prospect' => $data['prospect'] ?? null,
                'socio' => $data['socio'] ?? null,
                'grupo_empresarial_id' => $data['grupo_empresarial_id'] ?? null,
                'classificacao_id' => $data['classificacao_id'] ?? null,
                'regiao_id' => $data['regiao_id'] ?? null,
                'ativo' => $data['ativo'] ?? null,
            ], fn($v) => $v !== null);

            $pessoa->update($pessoaData);

            // Atualizar/Criar pessoa física
            if (isset($data['pessoa_fisica'])) {
                $pessoa->pessoaFisica()->updateOrCreate(
                    ['pessoa_id' => $pessoa->id],
                    $data['pessoa_fisica']
                );
            }

            // Atualizar/Criar pessoa jurídica
            if (isset($data['pessoa_juridica'])) {
                $pessoa->pessoaJuridica()->updateOrCreate(
                    ['pessoa_id' => $pessoa->id],
                    $data['pessoa_juridica']
                );
            }

            // Atualizar/Criar pessoa posto
            if (isset($data['pessoa_posto'])) {
                $pessoa->pessoaPosto()->updateOrCreate(
                    ['pessoa_id' => $pessoa->id],
                    $data['pessoa_posto']
                );
            }

            // Atualizar/Criar pessoa transportadora
            if (isset($data['pessoa_transportadora'])) {
                $pessoa->pessoaTransportadora()->updateOrCreate(
                    ['pessoa_id' => $pessoa->id],
                    $data['pessoa_transportadora']
                );
            }

            // Atualizar/Criar pessoa motorista
            if (isset($data['pessoa_motorista'])) {
                $pessoa->pessoaMotorista()->updateOrCreate(
                    ['pessoa_id' => $pessoa->id],
                    $data['pessoa_motorista']
                );
            }

            // Atualizar/Criar pessoa sócio
            if (isset($data['pessoa_socio'])) {
                $pessoa->pessoaSocio()->updateOrCreate(
                    ['pessoa_id' => $pessoa->id],
                    $data['pessoa_socio']
                );
            }

            // Sincronizar endereços (substituir todos)
            if (isset($data['enderecos'])) {
                $pessoa->enderecos()->delete();
                foreach ($data['enderecos'] as $endereco) {
                    $endereco['uuid'] = (string) Str::uuid();
                    $pessoa->enderecos()->create($endereco);
                }
            }

            // Sincronizar telefones
            if (isset($data['telefones'])) {
                $pessoa->telefones()->delete();
                foreach ($data['telefones'] as $telefone) {
                    $telefone['uuid'] = (string) Str::uuid();
                    $pessoa->telefones()->create($telefone);
                }
            }

            // Sincronizar emails
            if (isset($data['emails'])) {
                $pessoa->emails()->delete();
                foreach ($data['emails'] as $email) {
                    $email['uuid'] = (string) Str::uuid();
                    $pessoa->emails()->create($email);
                }
            }

            // Sincronizar contatos
            if (isset($data['contatos'])) {
                $pessoa->contatos()->delete();
                foreach ($data['contatos'] as $contato) {
                    $contato['uuid'] = (string) Str::uuid();
                    $pessoa->contatos()->create($contato);
                }
            }

            // Sincronizar dados bancários
            if (isset($data['dados_bancarios'])) {
                $pessoa->dadosBancarios()->delete();
                foreach ($data['dados_bancarios'] as $dadoBancario) {
                    $dadoBancario['uuid'] = (string) Str::uuid();
                    $pessoa->dadosBancarios()->create($dadoBancario);
                }
            }

            return $pessoa->fresh([
                'grupoEmpresarial',
                'classificacao',
                'regiao',
                'pessoaFisica',
                'pessoaJuridica',
                'pessoaPosto.rede',
                'pessoaPosto.bandeira',
                'pessoaTransportadora.tms',
                'pessoaMotorista',
                'pessoaSocio',
                'enderecos',
                'telefones',
                'emails',
                'contatos',
                'dadosBancarios.banco',
            ]);
        });
    }
}
