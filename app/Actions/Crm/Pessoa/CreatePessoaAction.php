<?php

namespace App\Actions\Crm\Pessoa;

use App\Models\Crm\Pessoa;
use App\Repositories\Crm\Pessoa\PessoaRepository;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreatePessoaAction
{
    public function __construct(
        private PessoaRepository $repo
    ) {}

    public function execute(array $data): Pessoa
    {
        // Validações de unicidade
        if (!empty($data['cpf_cnpj']) && $this->repo->existsByCpfCnpj($data['cpf_cnpj'])) {
            throw new DomainException('Já existe uma pessoa com este CPF/CNPJ.');
        }

        if (!empty($data['ruc']) && $this->repo->existsByRuc($data['ruc'])) {
            throw new DomainException('Já existe uma pessoa com este RUC.');
        }

        return DB::transaction(function () use ($data) {
            $uuid = (string) Str::uuid();

            // Criar pessoa principal
            $pessoaData = [
                'uuid' => $uuid,
                'internacional' => $data['internacional'] ?? false,
                'ruc' => $data['ruc'] ?? null,
                'cpf_cnpj' => $data['cpf_cnpj'] ?? null,
                'pf_pj' => $data['pf_pj'],
                'nome' => $data['nome'],
                'cliente' => $data['cliente'] ?? false,
                'fornecedor' => $data['fornecedor'] ?? false,
                'frota' => $data['frota'] ?? false,
                'motorista' => $data['motorista'] ?? false,
                'transportadora' => $data['transportadora'] ?? false,
                'posto' => $data['posto'] ?? false,
                'prospect' => $data['prospect'] ?? false,
                'socio' => $data['socio'] ?? false,
                'grupo_empresarial_id' => $data['grupo_empresarial_id'] ?? null,
                'classificacao_id' => $data['classificacao_id'] ?? null,
                'regiao_id' => $data['regiao_id'] ?? null,
                'ativo' => $data['ativo'] ?? true,
            ];

            $pessoa = Pessoa::create($pessoaData);

            // Criar especializações baseadas no tipo PF/PJ
            if ($data['pf_pj'] === 'PF' && isset($data['pessoa_fisica'])) {
                $data['pessoa_fisica']['uuid'] = (string) Str::uuid();
                $pessoa->fisica()->create($data['pessoa_fisica']);
            }

            if ($data['pf_pj'] === 'PJ' && isset($data['pessoa_juridica'])) {
                $data['pessoa_juridica']['uuid'] = (string) Str::uuid();
                $pessoa->juridica()->create($data['pessoa_juridica']);
            }

            // Criar especializações baseadas nos tipos (flags)
            if (($data['posto'] ?? false) && isset($data['pessoa_posto'])) {
                $data['pessoa_posto']['uuid'] = (string) Str::uuid();
                $pessoa->posto()->create($data['pessoa_posto']);
            }

            if (($data['transportadora'] ?? false) && isset($data['pessoa_transportadora'])) {
                $data['pessoa_transportadora']['uuid'] = (string) Str::uuid();
                $pessoa->transportadora()->create($data['pessoa_transportadora']);
            }

            if (($data['motorista'] ?? false) && isset($data['pessoa_motorista'])) {
                $data['pessoa_motorista']['uuid'] = (string) Str::uuid();
                $pessoa->motorista()->create($data['pessoa_motorista']);
            }

            if (($data['socio'] ?? false) && isset($data['pessoa_socio'])) {
                $data['pessoa_socio']['uuid'] = (string) Str::uuid();
                $pessoa->socio()->create($data['pessoa_socio']);
            }

            // Criar relacionamentos 1:N
            if (isset($data['enderecos'])) {
                foreach ($data['enderecos'] as $endereco) {
                    $endereco['uuid'] = (string) Str::uuid();
                    $pessoa->enderecos()->create($endereco);
                }
            }

            if (isset($data['telefones'])) {
                foreach ($data['telefones'] as $telefone) {
                    $telefone['uuid'] = (string) Str::uuid();
                    $pessoa->telefones()->create($telefone);
                }
            }

            if (isset($data['emails'])) {
                foreach ($data['emails'] as $email) {
                    $email['uuid'] = (string) Str::uuid();
                    $pessoa->emails()->create($email);
                }
            }

            if (isset($data['contatos'])) {
                foreach ($data['contatos'] as $contato) {
                    $contato['uuid'] = (string) Str::uuid();
                    $pessoa->contatos()->create($contato);
                }
            }

            if (isset($data['dados_bancarios'])) {
                foreach ($data['dados_bancarios'] as $dadoBancario) {
                    $dadoBancario['uuid'] = (string) Str::uuid();
                    $pessoa->dadosBancarios()->create($dadoBancario);
                }
            }

            return $pessoa->load([
                'grupoEmpresarial',
                'classificacao',
                'regiao',
                'fisica',
                'juridica',
                'posto.rede',
                'posto.bandeira',
                'transportadora.tms',
                'motorista',
                'socio',
                'enderecos',
                'telefones',
                'emails',
                'contatos',
                'dadosBancarios.banco',
            ]);
        });
    }
}
