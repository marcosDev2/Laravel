<?php

namespace App\Actions\Crm\Pessoa;

use App\Actions\Crm\Pessoa\Concerns\HandlesTransportadoraValidation;
use App\Models\Crm\Pessoa;
use App\Repositories\Crm\ClienteRepository;
use App\Repositories\Crm\ContatoRepository;
use App\Repositories\Crm\DadoBancarioRepository;
use App\Repositories\Crm\EmailRepository;
use App\Repositories\Crm\EmpresaRepository;
use App\Repositories\Crm\EnderecoRepository;
use App\Repositories\Crm\FisicaRepository;
use App\Repositories\Crm\FornecedorRepository;
use App\Repositories\Crm\JuridicaRepository;
use App\Repositories\Crm\MotoristaRepository;
use App\Repositories\Crm\PessoaRepository;
use App\Repositories\Crm\PostoRepository;
use App\Repositories\Crm\SocioRepository;
use App\Repositories\Crm\SocioVinculoRepository;
use App\Repositories\Crm\TelefoneRepository;
use App\Repositories\Crm\TransportadoraRepository;
use DomainException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UpdatePessoaAction
{
    use HandlesTransportadoraValidation;

    public function __construct(
        private PessoaRepository $pessoaRepo,
        private FisicaRepository $fisicaRepo,
        private JuridicaRepository $juridicaRepo,
        private PostoRepository $postoRepo,
        private TransportadoraRepository $transportadoraRepo,
        private MotoristaRepository $motoristaRepo,
        private SocioRepository $socioRepo,
        private EmpresaRepository $empresaRepo,
        private ClienteRepository $clienteRepo,
        private FornecedorRepository $fornecedorRepo,
        private EnderecoRepository $enderecoRepo,
        private TelefoneRepository $telefoneRepo,
        private EmailRepository $emailRepo,
        private ContatoRepository $contatoRepo,
        private DadoBancarioRepository $dadoBancarioRepo,
        private SocioVinculoRepository $socioVinculoRepo,
    ) {
    }

    public function execute(string $uuid, array $data): Pessoa
    {
        try {
            $pessoa = $this->pessoaRepo->findByUuidOrFail($uuid);
        } catch (ModelNotFoundException $e) {
            throw new DomainException('Pessoa não encontrada.');
        }

        // Validações de unicidade
        if (!empty($data['cpf_cnpj']) && $this->pessoaRepo->existsByCpfCnpj($data['cpf_cnpj'], $pessoa->id)) {
            throw new DomainException('Já existe uma pessoa com este CPF/CNPJ.');
        }

        if (!empty($data['ruc']) && $this->pessoaRepo->existsByRuc($data['ruc'], $pessoa->id)) {
            throw new DomainException('Já existe uma pessoa com este RUC.');
        }

        return DB::transaction(function () use ($pessoa, $data) {
            // Atualizar dados principais (usando uuid diretamente para relacionamentos)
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
                'grupo_empresarial_uuid' => $data['grupo_empresarial_uuid'] ?? null,
                'classificacao_uuid' => $data['classificacao_uuid'] ?? null,
                'regiao_uuid' => $data['regiao_uuid'] ?? null,
                'ativo' => $data['ativo'] ?? null,
            ], fn($v) => $v !== null);

            $pessoa->update($pessoaData);

            // Atualizar/Criar pessoa física
            if (isset($data['pessoa_fisica'])) {
                $fisicaData = $data['pessoa_fisica'];
                $fisicaData['uuid'] = $pessoa->fisica?->uuid ?? (string) Str::uuid();
                $this->fisicaRepo->updateOrCreate(
                    ['pessoa_uuid' => $pessoa->uuid],
                    $fisicaData
                );
            }

            // Atualizar/Criar pessoa jurídica
            if (isset($data['pessoa_juridica'])) {
                $juridicaData = $data['pessoa_juridica'];
                $juridicaData['uuid'] = $pessoa->juridica?->uuid ?? (string) Str::uuid();
                $this->juridicaRepo->updateOrCreate(
                    ['pessoa_uuid' => $pessoa->uuid],
                    $juridicaData
                );
            }

            // Atualizar/Criar/Deletar pessoa posto baseado na flag
            if (array_key_exists('posto', $data)) {
                if ($data['posto']) {
                    $postoData = $data['pessoa_posto'] ?? [];
                    $postoData['uuid'] = $pessoa->posto?->uuid ?? (string) Str::uuid();
                    $this->postoRepo->updateOrCreate(
                        ['pessoa_uuid' => $pessoa->uuid],
                        $postoData
                    );
                } else {
                    $this->postoRepo->deleteByPessoaUuid($pessoa->uuid);
                }
            }

            // Atualizar/Criar/Deletar pessoa transportadora baseado na flag
            if (array_key_exists('transportadora', $data)) {
                if ($data['transportadora']) {
                    $transportadoraData = $data['pessoa_transportadora'] ?? [];
                    $existingTransportadora = $pessoa->transportadora()->first();
                    $transportadoraData['uuid'] = $existingTransportadora?->uuid ?? (string) Str::uuid();
                    $currentValues = $existingTransportadora?->only([
                        'tipo_validacao_link',
                        'tipo_validacao_telefone',
                        'tipo_validacao_email',
                        'validacao_link',
                        'validacao_telefone',
                        'validacao_email',
                    ]) ?? [];
                    $transportadoraData = $this->normalizeTransportadoraValidationData(
                        $transportadoraData,
                        $currentValues
                    );
                    $this->transportadoraRepo->updateOrCreate(
                        ['pessoa_uuid' => $pessoa->uuid],
                        $transportadoraData
                    );
                } else {
                    $this->transportadoraRepo->deleteByPessoaUuid($pessoa->uuid);
                }
            }

            // Atualizar/Criar/Deletar pessoa motorista baseado na flag
            if (array_key_exists('motorista', $data)) {
                if ($data['motorista']) {
                    $motoristaData = $data['pessoa_motorista'] ?? [];
                    $motoristaData['uuid'] = $pessoa->motorista?->uuid ?? (string) Str::uuid();
                    $this->motoristaRepo->updateOrCreate(
                        ['pessoa_uuid' => $pessoa->uuid],
                        $motoristaData
                    );
                } else {
                    $this->motoristaRepo->deleteByPessoaUuid($pessoa->uuid);
                }
            }

            // Atualizar/Criar/Deletar pessoa sócio baseado na flag
            if (array_key_exists('socio', $data)) {
                if ($data['socio']) {
                    $this->socioRepo->updateOrCreate(
                        ['pessoa_uuid' => $pessoa->uuid],
                        ['uuid' => $pessoa->socio?->uuid ?? (string) Str::uuid()]
                    );
                } else {
                    $this->socioRepo->deleteByPessoaUuid($pessoa->uuid);
                }
            }

            //mexi aqui
            // Atualizar/Criar pessoa empresa (especialização - apenas indica que a pessoa é uma empresa)
            if (array_key_exists('empresa', $data)) {
                if ($data['empresa']) {
                    if (!$pessoa->relationLoaded('pessoaEmpresa')) {
                        $pessoa->load('pessoaEmpresa');
                    }

                    $this->empresaRepo->updateOrCreate(
                        ['pessoa_uuid' => $pessoa->uuid],
                        [
                            'uuid' => $pessoa->pessoaEmpresa?->uuid ?? (string) Str::uuid(),
                            'ativo' => true,
                        ]
                    );
                } else {
                    $empresa = $pessoa->relationLoaded('pessoaEmpresa')
                        ? $pessoa->pessoaEmpresa
                        : $this->empresaRepo->findByPessoaUuid($pessoa->uuid);

                    if ($empresa) {
                        $this->empresaRepo->update($empresa, ['ativo' => false]);
                    }
                }
            }

            // Atualizar/Criar cliente
            if (array_key_exists('cliente', $data)) {
                if (isset($data['cliente']) && is_array($data['cliente'])) {
                    $this->clienteRepo->updateOrCreate(
                        ['pessoa_uuid' => $pessoa->uuid],
                        [
                            'uuid' => $pessoa->cliente?->uuid ?? (string) Str::uuid(),
                            'pessoa_uuid' => $pessoa->uuid,
                            'financeiro_categoria_uuid' => $data['cliente']['financeiro_categoria_uuid'],
                            'ativo' => true,
                        ]
                    );
                    $pessoa->update(['cliente' => true]);
                } elseif ($data['cliente']) {
                    $pessoa->update(['cliente' => true]);
                } else {
                    $this->clienteRepo->deleteByPessoaUuid($pessoa->uuid);
                    $pessoa->update(['cliente' => false]);
                }
            }

            // Atualizar/Criar fornecedor
            if (array_key_exists('fornecedor', $data)) {
                if (isset($data['fornecedor']) && is_array($data['fornecedor'])) {
                    $this->fornecedorRepo->updateOrCreate(
                        ['pessoa_uuid' => $pessoa->uuid],
                        [
                            'uuid' => $pessoa->fornecedor?->uuid ?? (string) Str::uuid(),
                            'pessoa_uuid' => $pessoa->uuid,
                            'financeiro_categoria_uuid' => $data['fornecedor']['financeiro_categoria_uuid'],
                            'ativo' => true,
                        ]
                    );
                    $pessoa->update(['fornecedor' => true]);
                } elseif ($data['fornecedor']) {
                    $pessoa->update(['fornecedor' => true]);
                } else {
                    $this->fornecedorRepo->deleteByPessoaUuid($pessoa->uuid);
                    $pessoa->update(['fornecedor' => false]);
                }
            }

            // Deletar endereços específicos
            if (!empty($data['enderecos_deleted_uuids'])) {
                foreach ($data['enderecos_deleted_uuids'] as $uuid) {
                    $this->enderecoRepo->deleteByUuid($uuid);
                }
            }

            // Atualizar/Criar endereços
            if (isset($data['enderecos'])) {
                foreach ($data['enderecos'] as $endereco) {
                    if (!empty($endereco['uuid'])) {
                        // Atualizar existente
                        $existingEndereco = $this->enderecoRepo->findByUuid($endereco['uuid']);
                        if ($existingEndereco) {
                            $this->enderecoRepo->update($existingEndereco, $endereco);
                        }
                    } else {
                        // Criar novo
                        $endereco['uuid'] = (string) Str::uuid();
                        $endereco['pessoa_uuid'] = $pessoa->uuid;
                        $this->enderecoRepo->create($endereco);
                    }
                }
            }

            // Deletar telefones específicos
            if (!empty($data['telefones_deleted_uuids'])) {
                foreach ($data['telefones_deleted_uuids'] as $uuid) {
                    $this->telefoneRepo->deleteByUuid($uuid);
                }
            }

            // Atualizar/Criar telefones
            if (isset($data['telefones'])) {
                foreach ($data['telefones'] as $telefone) {
                    if (!empty($telefone['uuid'])) {
                        // Atualizar existente
                        $existingTelefone = $this->telefoneRepo->findByUuid($telefone['uuid']);
                        if ($existingTelefone) {
                            $this->telefoneRepo->update($existingTelefone, $telefone);
                        }
                    } else {
                        // Criar novo
                        $telefone['uuid'] = (string) Str::uuid();
                        $telefone['pessoa_uuid'] = $pessoa->uuid;
                        $this->telefoneRepo->create($telefone);
                    }
                }
            }

            // Deletar emails específicos
            if (!empty($data['emails_deleted_uuids'])) {
                foreach ($data['emails_deleted_uuids'] as $uuid) {
                    $this->emailRepo->deleteByUuid($uuid);
                }
            }

            // Atualizar/Criar emails
            if (isset($data['emails'])) {
                foreach ($data['emails'] as $email) {
                    if (!empty($email['uuid'])) {
                        // Atualizar existente
                        $existingEmail = $this->emailRepo->findByUuid($email['uuid']);
                        if ($existingEmail) {
                            $this->emailRepo->update($existingEmail, $email);
                        }
                    } else {
                        // Criar novo
                        $email['uuid'] = (string) Str::uuid();
                        $email['pessoa_uuid'] = $pessoa->uuid;
                        $this->emailRepo->create($email);
                    }
                }
            }

            // Deletar contatos específicos
            if (!empty($data['contatos_deleted_uuids'])) {
                foreach ($data['contatos_deleted_uuids'] as $uuid) {
                    $this->contatoRepo->deleteByUuid($uuid);
                }
            }

            // Atualizar/Criar contatos
            if (isset($data['contatos'])) {
                foreach ($data['contatos'] as $contato) {
                    if (!empty($contato['uuid'])) {
                        // Atualizar existente
                        $existingContato = $this->contatoRepo->findByUuid($contato['uuid']);
                        if ($existingContato) {
                            $this->contatoRepo->update($existingContato, $contato);
                        }
                    } else {
                        // Criar novo
                        $contato['uuid'] = (string) Str::uuid();
                        $contato['pessoa_uuid'] = $pessoa->uuid;
                        $this->contatoRepo->create($contato);
                    }
                }
            }

            // Deletar dados bancários específicos
            if (!empty($data['dados_bancarios_deleted_uuids'])) {
                foreach ($data['dados_bancarios_deleted_uuids'] as $uuid) {
                    $this->dadoBancarioRepo->deleteByUuid($uuid);
                }
            }

            // Atualizar/Criar dados bancários
            if (isset($data['dados_bancarios'])) {
                foreach ($data['dados_bancarios'] as $dadoBancario) {
                    if (!empty($dadoBancario['uuid'])) {
                        // Atualizar existente
                        $existingDadoBancario = $this->dadoBancarioRepo->findByUuid($dadoBancario['uuid']);
                        if ($existingDadoBancario) {
                            $this->dadoBancarioRepo->update($existingDadoBancario, $dadoBancario);
                        }
                    } else {
                        // Criar novo
                        $dadoBancario['uuid'] = (string) Str::uuid();
                        $dadoBancario['pessoa_uuid'] = $pessoa->uuid;
                        $this->dadoBancarioRepo->create($dadoBancario);
                    }
                }
            }

            // Deletar vínculos de sócios específicos
            if (!empty($data['vinculos_socios_deleted_uuids'])) {
                foreach ($data['vinculos_socios_deleted_uuids'] as $uuid) {
                    $existing = $this->socioVinculoRepo->findByUuid($uuid);
                    if ($existing) {
                        $this->socioVinculoRepo->delete($existing);
                    }
                }
            }

            // Atualizar/Criar vínculos de sócios (quando PJ)
            if ($pessoa->pf_pj === 'PJ' && isset($data['vinculos_socios'])) {
                foreach ($data['vinculos_socios'] as $vinculoData) {
                    $pessoaSocio = $this->pessoaRepo->findByUuid($vinculoData['pessoa_uuid']);
                    if (!$pessoaSocio)
                        continue;

                    // Verificar se a pessoa tem flag socio=true
                    if (!$pessoaSocio->socio) {
                        $pessoaSocio->update(['socio' => true]);
                    }

                    // Criar especialização de sócio se não existir
                    $existingSocio = $this->socioRepo->findByPessoaUuid($pessoaSocio->uuid);
                    if (!$existingSocio) {
                        $this->socioRepo->create([
                            'uuid' => (string) Str::uuid(),
                            'pessoa_uuid' => $pessoaSocio->uuid,
                        ]);
                    }

                    if (!empty($vinculoData['uuid'])) {
                        // Atualizar existente
                        $existingVinculo = $this->socioVinculoRepo->findByUuid($vinculoData['uuid']);
                        if ($existingVinculo) {
                            $this->socioVinculoRepo->update($existingVinculo, [
                                'qualificacao_socio_uuid' => $vinculoData['qualificacao_socio_uuid'] ?? null,
                                'cota' => $vinculoData['cota'] ?? null,
                            ]);
                        }
                    } else {
                        // Criar novo vínculo
                        $this->socioVinculoRepo->create([
                            'uuid' => (string) Str::uuid(),
                            'pessoa_juridica_uuid' => $pessoa->uuid,
                            'pessoa_socio_uuid' => $pessoaSocio->uuid,
                            'qualificacao_socio_uuid' => $vinculoData['qualificacao_socio_uuid'] ?? null,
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
                'pessoaEmpresa',
                'cliente.financeiroCategoria',
                'fornecedor.financeiroCategoria',
                'enderecos.cidade.estado',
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
