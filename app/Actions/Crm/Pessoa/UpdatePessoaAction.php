<?php

namespace App\Actions\Crm\Pessoa;

use App\Models\Crm\Pessoa;
use App\Repositories\Crm\Pessoa\PessoaRepository;
use DomainException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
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

class UpdatePessoaAction
{
    public function __construct(
        private PessoaRepository $repo
    ) {}

    public function execute(string $uuid, array $data): Pessoa
    {
        try {
            $pessoa = $this->repo->findByUuidOrFail($uuid);
        } catch (ModelNotFoundException $e) {
            throw new DomainException('Pessoa não encontrada.');
        }

        // Validações de unicidade
        if (!empty($data['cpf_cnpj']) && $this->repo->existsByCpfCnpj($data['cpf_cnpj'], $pessoa->id)) {
            throw new DomainException('Já existe uma pessoa com este CPF/CNPJ.');
        }

        if (!empty($data['ruc']) && $this->repo->existsByRuc($data['ruc'], $pessoa->id)) {
            throw new DomainException('Já existe uma pessoa com este RUC.');
        }

        return DB::transaction(function () use ($pessoa, $data) {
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

            // Atualizar dados principais (cliente e fornecedor são tratados separadamente)
            $pessoaData = array_filter([
                'internacional' => $data['internacional'] ?? null,
                'ruc' => $data['ruc'] ?? null,
                'cpf_cnpj' => $data['cpf_cnpj'] ?? null,
                'pf_pj' => $data['pf_pj'] ?? null,
                'nome' => $data['nome'] ?? null,
                'frota' => $data['frota'] ?? null,
                'motorista' => $data['motorista'] ?? null,
                'transportadora' => $data['transportadora'] ?? null,
                'posto' => $data['posto'] ?? null,
                'prospect' => $data['prospect'] ?? null,
                'socio' => $data['socio'] ?? null,
                'empresa' => $data['empresa'] ?? null,
                'grupo_empresarial_id' => $data['grupo_empresarial_id'] ?? null,
                'classificacao_id' => $data['classificacao_id'] ?? null,
                'regiao_id' => $data['regiao_id'] ?? null,
                'ativo' => $data['ativo'] ?? null,
            ], fn($v) => $v !== null);

            $pessoa->update($pessoaData);

            // Atualizar/Criar pessoa física
            if (isset($data['pessoa_fisica'])) {
                $data['pessoa_fisica']['uuid'] = $pessoa->fisica?->uuid ?? (string) Str::uuid();
                $pessoa->fisica()->updateOrCreate(
                    ['pessoa_id' => $pessoa->id],
                    $data['pessoa_fisica']
                );
            }

            // Atualizar/Criar pessoa jurídica
            if (isset($data['pessoa_juridica'])) {
                $data['pessoa_juridica']['uuid'] = $pessoa->juridica?->uuid ?? (string) Str::uuid();
                $pessoa->juridica()->updateOrCreate(
                    ['pessoa_id' => $pessoa->id],
                    $data['pessoa_juridica']
                );
            }

            // Atualizar/Criar pessoa posto
            if (isset($data['pessoa_posto'])) {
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

                $data['pessoa_posto']['uuid'] = $pessoa->posto?->uuid ?? (string) Str::uuid();
                $pessoa->posto()->updateOrCreate(
                    ['pessoa_id' => $pessoa->id],
                    $data['pessoa_posto']
                );
            }

            // Atualizar/Criar pessoa transportadora
            if (isset($data['pessoa_transportadora'])) {
                if (!empty($data['pessoa_transportadora']['tms_uuid'])) {
                    $t = Tms::where('uuid', $data['pessoa_transportadora']['tms_uuid'])->first();
                    $data['pessoa_transportadora']['tms_id'] = $t?->id;
                    unset($data['pessoa_transportadora']['tms_uuid']);
                }
                $data['pessoa_transportadora']['uuid'] = $pessoa->transportadora?->uuid ?? (string) Str::uuid();
                $pessoa->transportadora()->updateOrCreate(
                    ['pessoa_id' => $pessoa->id],
                    $data['pessoa_transportadora']
                );
            }

            // Atualizar/Criar pessoa motorista
            if (isset($data['pessoa_motorista'])) {
                $data['pessoa_motorista']['uuid'] = $pessoa->motorista?->uuid ?? (string) Str::uuid();
                $pessoa->motorista()->updateOrCreate(
                    ['pessoa_id' => $pessoa->id],
                    $data['pessoa_motorista']
                );
            }

            // Atualizar/Criar pessoa sócio (especialização - apenas indica que a pessoa é um sócio)
            if (isset($data['pessoa_socio'])) {
                $pessoa->socio()->updateOrCreate(
                    ['pessoa_id' => $pessoa->id],
                    ['uuid' => $pessoa->socio?->uuid ?? (string) Str::uuid()]
                );
            }

            // Atualizar/Criar pessoa empresa (especialização - apenas indica que a pessoa é uma empresa)
            if (array_key_exists('empresa', $data)) {
                if ($data['empresa']) {
                    $pessoa->empresa()->updateOrCreate(
                        ['pessoa_id' => $pessoa->id],
                        ['uuid' => $pessoa->empresa?->uuid ?? (string) Str::uuid(), 'ativo' => true]
                    );
                } else {
                    $pessoa->empresa()->delete();
                }
            }

            // Atualizar/Criar cliente
            if (array_key_exists('cliente', $data)) {
                if (isset($data['cliente']) && is_array($data['cliente'])) {
                    $pessoa->cliente()->updateOrCreate(
                        ['pessoa_id' => $pessoa->id],
                        ['financeiro_categoria_uuid' => $data['cliente']['financeiro_categoria_uuid'], 'ativo' => true]
                    );
                    $pessoa->update(['cliente' => true]);
                } elseif ($data['cliente']) {
                    $pessoa->update(['cliente' => true]);
                } else {
                    $pessoa->cliente()->delete();
                    $pessoa->update(['cliente' => false]);
                }
            }

            // Atualizar/Criar fornecedor
            if (array_key_exists('fornecedor', $data)) {
                if (isset($data['fornecedor']) && is_array($data['fornecedor'])) {
                    $pessoa->fornecedor()->updateOrCreate(
                        ['pessoa_id' => $pessoa->id],
                        ['financeiro_categoria_uuid' => $data['fornecedor']['financeiro_categoria_uuid'], 'ativo' => true]
                    );
                    $pessoa->update(['fornecedor' => true]);
                } elseif ($data['fornecedor']) {
                    $pessoa->update(['fornecedor' => true]);
                } else {
                    $pessoa->fornecedor()->delete();
                    $pessoa->update(['fornecedor' => false]);
                }
            }

            // Deletar endereços específicos
            if (!empty($data['enderecos_deleted_uuids'])) {
                $pessoa->enderecos()->whereIn('uuid', $data['enderecos_deleted_uuids'])->delete();
            }

            // Atualizar/Criar endereços
            if (isset($data['enderecos'])) {
                foreach ($data['enderecos'] as $endereco) {
                    if (!empty($endereco['estado_uuid'])) {
                        $e = Estado::where('uuid', $endereco['estado_uuid'])->first();
                        $endereco['estado_id'] = $e?->id;
                    }
                    if (!empty($endereco['cidade_uuid'])) {
                        $ci = Cidade::where('uuid', $endereco['cidade_uuid'])->first();
                        $endereco['cidade_id'] = $ci?->id;
                    }
                    unset($endereco['estado_uuid']);
                    unset($endereco['cidade_uuid']);
                    if (!empty($endereco['uuid'])) {
                        // Atualizar existente
                        $pessoa->enderecos()->where('uuid', $endereco['uuid'])->update($endereco);
                    } else {
                        // Criar novo
                        $endereco['uuid'] = (string) Str::uuid();
                        $pessoa->enderecos()->create($endereco);
                    }
                }
            }

            // Deletar telefones específicos
            if (!empty($data['telefones_deleted_uuids'])) {
                $pessoa->telefones()->whereIn('uuid', $data['telefones_deleted_uuids'])->delete();
            }

            // Atualizar/Criar telefones
            if (isset($data['telefones'])) {
                foreach ($data['telefones'] as $telefone) {
                    if (!empty($telefone['uuid'])) {
                        // Atualizar existente
                        $pessoa->telefones()->where('uuid', $telefone['uuid'])->update($telefone);
                    } else {
                        // Criar novo
                        $telefone['uuid'] = (string) Str::uuid();
                        $pessoa->telefones()->create($telefone);
                    }
                }
            }

            // Deletar emails específicos
            if (!empty($data['emails_deleted_uuids'])) {
                $pessoa->emails()->whereIn('uuid', $data['emails_deleted_uuids'])->delete();
            }

            // Atualizar/Criar emails
            if (isset($data['emails'])) {
                foreach ($data['emails'] as $email) {
                    if (!empty($email['uuid'])) {
                        // Atualizar existente
                        $pessoa->emails()->where('uuid', $email['uuid'])->update($email);
                    } else {
                        // Criar novo
                        $email['uuid'] = (string) Str::uuid();
                        $pessoa->emails()->create($email);
                    }
                }
            }

            // Deletar contatos específicos
            if (!empty($data['contatos_deleted_uuids'])) {
                $pessoa->contatos()->whereIn('uuid', $data['contatos_deleted_uuids'])->delete();
            }

            // Atualizar/Criar contatos
            if (isset($data['contatos'])) {
                foreach ($data['contatos'] as $contato) {
                    if (!empty($contato['uuid'])) {
                        // Atualizar existente
                        $pessoa->contatos()->where('uuid', $contato['uuid'])->update($contato);
                    } else {
                        // Criar novo
                        $contato['uuid'] = (string) Str::uuid();
                        $pessoa->contatos()->create($contato);
                    }
                }
            }

            // Deletar dados bancários específicos
            if (!empty($data['dados_bancarios_deleted_uuids'])) {
                $pessoa->dadosBancarios()->whereIn('uuid', $data['dados_bancarios_deleted_uuids'])->delete();
            }

            // Atualizar/Criar dados bancários
            if (isset($data['dados_bancarios'])) {
                foreach ($data['dados_bancarios'] as $dadoBancario) {
                    if (!empty($dadoBancario['banco_uuid'])) {
                        $b = Banco::where('uuid', $dadoBancario['banco_uuid'])->first();
                        $dadoBancario['banco_id'] = $b?->id;
                        unset($dadoBancario['banco_uuid']);
                    }
                    if (!empty($dadoBancario['uuid'])) {
                        // Atualizar existente
                        $pessoa->dadosBancarios()->where('uuid', $dadoBancario['uuid'])->update($dadoBancario);
                    } else {
                        // Criar novo
                        $dadoBancario['uuid'] = (string) Str::uuid();
                        $pessoa->dadosBancarios()->create($dadoBancario);
                    }
                }
            }

            // Deletar vínculos de sócios específicos
            if (!empty($data['vinculos_socios_deleted_uuids'])) {
                $pessoa->sociosVinculos()->whereIn('uuid', $data['vinculos_socios_deleted_uuids'])->delete();
            }

            // Atualizar/Criar vínculos de sócios (quando PJ)
            if ($pessoa->pf_pj === 'PJ' && isset($data['vinculos_socios'])) {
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
                    
                    if (!empty($vinculoData['uuid'])) {
                        // Atualizar existente
                        $pessoa->sociosVinculos()->where('uuid', $vinculoData['uuid'])->update([
                            'qualificacao_socio_id' => $qualificacaoId,
                            'cota' => $vinculoData['cota'] ?? null,
                        ]);
                    } else {
                        // Criar novo vínculo
                        SocioVinculo::create([
                            'uuid' => (string) Str::uuid(),
                            'pessoa_juridica_id' => $pessoa->id,
                            'pessoa_socio_id' => $pessoaSocio->id,
                            'qualificacao_socio_id' => $qualificacaoId,
                            'cota' => $vinculoData['cota'] ?? null,
                        ]);
                    }
                }
            }

            return $pessoa->fresh([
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
