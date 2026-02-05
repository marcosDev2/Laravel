<?php

namespace App\Actions\Crm\Pessoa;

use App\Models\Crm\Pessoa;
use App\Repositories\Crm\Pessoa\PessoaRepository;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\Crm\Rede;
use App\Models\Crm\Bandeira;
use App\Models\Crm\GrupoEmpresarial;
use App\Models\Crm\Classificacao;
use App\Models\Crm\Regiao;
use App\Models\Crm\Tms;
use App\Models\Crm\Estado;
use App\Models\Crm\Cidade;
use App\Models\Crm\Banco;
use App\Models\Crm\Socio;
use App\Models\Crm\SocioVinculo;
use App\Models\Crm\QualificacaoSocio;

class CreatePessoaAction
{
    public function __construct(
        private PessoaRepository $repo
    ) {
    }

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

            $clientePayload = $data['cliente'] ?? null;
            $fornecedorPayload = $data['fornecedor'] ?? null;
            $clienteFlag = is_array($clientePayload) ? true : (bool) $clientePayload;
            $fornecedorFlag = is_array($fornecedorPayload) ? true : (bool) $fornecedorPayload;

            // Mapear UUIDs de relacionamentos (se enviados) para os respectivos IDs
            if (!empty($data['grupo_empresarial_uuid'])) {
                $g = GrupoEmpresarial::where('uuid', $data['grupo_empresarial_uuid'])->first();
                $data['grupo_empresarial_id'] = $g?->id;
            }
            if (!empty($data['classificacao_uuid'])) {
                $c = Classificacao::where('uuid', $data['classificacao_uuid'])->first();
                $data['classificacao_id'] = $c?->id;
            }
            if (!empty($data['regiao_uuid'])) {
                $r = Regiao::where('uuid', $data['regiao_uuid'])->first();
                $data['regiao_id'] = $r?->id;
            }

            // Criar pessoa principal
            $pessoaData = [
                'uuid' => $uuid,
                'internacional' => $data['internacional'] ?? false,
                'ruc' => $data['ruc'] ?? null,
                'cpf_cnpj' => $data['cpf_cnpj'] ?? null,
                'pf_pj' => $data['pf_pj'],
                'nome' => $data['nome'],
                'cliente' => $clienteFlag,
                'fornecedor' => $fornecedorFlag,
                'frota' => $data['frota'] ?? false,
                'motorista' => $data['motorista'] ?? false,
                'transportadora' => $data['transportadora'] ?? false,
                'posto' => $data['posto'] ?? false,
                'prospect' => $data['prospect'] ?? false,
                'socio' => $data['socio'] ?? false,
                'empresa' => $data['empresa'] ?? false,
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
                // aceitar `rede_uuid` / `bandeira_uuid` no payload e mapear para ids
                if (!empty($data['pessoa_posto']['rede_uuid'])) {
                    $rede = Rede::where('uuid', $data['pessoa_posto']['rede_uuid'])->first();
                    $data['pessoa_posto']['rede_id'] = $rede?->id;
                    unset($data['pessoa_posto']['rede_uuid']);
                }
                if (!empty($data['pessoa_posto']['bandeira_uuid'])) {
                    $bandeira = Bandeira::where('uuid', $data['pessoa_posto']['bandeira_uuid'])->first();
                    $data['pessoa_posto']['bandeira_id'] = $bandeira?->id;
                    unset($data['pessoa_posto']['bandeira_uuid']);
                }

                $data['pessoa_posto']['uuid'] = (string) Str::uuid();
                $pessoa->posto()->create($data['pessoa_posto']);
            }

            if (($data['transportadora'] ?? false) && isset($data['pessoa_transportadora'])) {
                if (!empty($data['pessoa_transportadora']['tms_uuid'])) {
                    $t = Tms::where('uuid', $data['pessoa_transportadora']['tms_uuid'])->first();
                    $data['pessoa_transportadora']['tms_id'] = $t?->id;
                    unset($data['pessoa_transportadora']['tms_uuid']);
                }
                $data['pessoa_transportadora']['uuid'] = (string) Str::uuid();
                $pessoa->transportadora()->create($data['pessoa_transportadora']);
            }

            if (($data['motorista'] ?? false) && isset($data['pessoa_motorista'])) {
                $data['pessoa_motorista']['uuid'] = (string) Str::uuid();
                $pessoa->motorista()->create($data['pessoa_motorista']);
            }

            // Criar especialização sócio (apenas indica que a pessoa é um sócio)
            if (($data['socio'] ?? false)) {
                $pessoa->socio()->create([
                    'uuid' => (string) Str::uuid(),
                ]);
            }

            // Criar especialização empresa (apenas indica que a pessoa é uma empresa)
            if (($data['empresa'] ?? false)) {
                $pessoa->empresa()->create([
                    'uuid' => (string) Str::uuid(),
                    'ativo' => true,
                ]);
            }

            // Criar cliente
            if (isset($data['cliente']) && is_array($data['cliente'])) {
                $pessoa->cliente()->create([
                    'financeiro_categoria_uuid' => $data['cliente']['financeiro_categoria_uuid'],
                    'ativo' => true,
                ]);
                // Atualizar flag na pessoa
                $pessoa->update(['cliente' => true]);
            }

            // Criar fornecedor
            if (isset($data['fornecedor']) && is_array($data['fornecedor'])) {
                $pessoa->fornecedor()->create([
                    'financeiro_categoria_uuid' => $data['fornecedor']['financeiro_categoria_uuid'],
                    'ativo' => true,
                ]);
                // Atualizar flag na pessoa
                $pessoa->update(['fornecedor' => true]);
            }

            // Criar relacionamentos 1:N
            if (isset($data['enderecos'])) {
                foreach ($data['enderecos'] as $endereco) {
                    // if (!empty($endereco['estado_uuid'])) {
                    //     $e = Estado::where('uuid', $endereco['estado_uuid'])->first();
                    //     $endereco['estado_id'] = $e?->id;
                    // }
                    if (!empty($endereco['cidade_uuid'])) {
                        $ci = Cidade::where('uuid', $endereco['cidade_uuid'])->first();
                        $endereco['cidade_id'] = $ci?->id;
                    }
                    unset($endereco['estado_uuid']);
                    unset($endereco['cidade_uuid']);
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
                    if (!empty($dadoBancario['banco_uuid'])) {
                        $b = Banco::where('uuid', $dadoBancario['banco_uuid'])->first();
                        $dadoBancario['banco_id'] = $b?->id;
                    }
                    $dadoBancario['uuid'] = (string) Str::uuid();
                    unset($dadoBancario['banco_uuid']);
                    $pessoa->dadosBancarios()->create($dadoBancario);
                }
            }

            // Vincular sócios (quando PJ é criada já com sócios)
            if ($data['pf_pj'] === 'PJ' && isset($data['vinculos_socios'])) {
                foreach ($data['vinculos_socios'] as $vinculoData) {
                    $pessoaSocio = Pessoa::where('uuid', $vinculoData['pessoa_uuid'])->first();
                    if (!$pessoaSocio) continue;
                    
                    // Verificar se a pessoa tem flag socio=true
                    if (!$pessoaSocio->socio) {
                        $pessoaSocio->update(['socio' => true]);
                    }
                    
                    // Criar especialização de sócio se não existir
                    Socio::firstOrCreate(
                        ['pessoa_id' => $pessoaSocio->id],
                        ['uuid' => (string) Str::uuid()]
                    );
                    
                    // Mapear qualificação se enviada
                    $qualificacaoId = null;
                    if (!empty($vinculoData['qualificacao_socio_uuid'])) {
                        $qs = QualificacaoSocio::where('uuid', $vinculoData['qualificacao_socio_uuid'])->first();
                        $qualificacaoId = $qs?->id;
                    }
                    
                    // Criar vínculo
                    SocioVinculo::create([
                        'uuid' => (string) Str::uuid(),
                        'pessoa_juridica_id' => $pessoa->id,
                        'pessoa_socio_id' => $pessoaSocio->id,
                        'qualificacao_socio_id' => $qualificacaoId,
                        'cota' => $vinculoData['cota'] ?? null,
                    ]);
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
                'empresa',
                'cliente.financeiroCategoria',
                'fornecedor.financeiroCategoria',
                'enderecos.estado',
                'enderecos.cidade',
                'telefones',
                'emails',
                'contatos',
                'dadosBancarios.banco',
                'sociosVinculos.pessoaSocio',
                'sociosVinculos.qualificacaoSocio',
                'empresasComoSocio.pessoaJuridica',
                'empresasComoSocio.qualificacaoSocio',
            ]);
        });
    }
}
