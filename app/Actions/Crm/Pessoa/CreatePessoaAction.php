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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreatePessoaAction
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

    public function execute(array $data): Pessoa
    {
        // Validações de unicidade
        if (!empty($data['cpf_cnpj']) && $this->pessoaRepo->existsByCpfCnpj($data['cpf_cnpj'])) {
            throw new DomainException('Já existe uma pessoa com este CPF/CNPJ.');
        }

        if (!empty($data['ruc']) && $this->pessoaRepo->existsByRuc($data['ruc'])) {
            throw new DomainException('Já existe uma pessoa com este RUC.');
        }

        return DB::transaction(function () use ($data) {
            $uuid = (string) Str::uuid();

            $clientePayload = $data['cliente'] ?? null;
            $fornecedorPayload = $data['fornecedor'] ?? null;
            $clienteFlag = is_array($clientePayload) ? true : (bool) $clientePayload;
            $fornecedorFlag = is_array($fornecedorPayload) ? true : (bool) $fornecedorPayload;

            // Criar pessoa principal (usando uuid diretamente para relacionamentos)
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
                'grupo_empresarial_uuid' => $data['grupo_empresarial_uuid'] ?? null,
                'classificacao_uuid' => $data['classificacao_uuid'] ?? null,
                'regiao_uuid' => $data['regiao_uuid'] ?? null,
                'ativo' => $data['ativo'] ?? true,
            ];

            $pessoa = Pessoa::create($pessoaData);

            // Criar especializações baseadas no tipo PF/PJ
            if ($data['pf_pj'] === 'PF' && isset($data['pessoa_fisica'])) {
                $fisicaData = $data['pessoa_fisica'];
                $fisicaData['uuid'] = (string) Str::uuid();
                $fisicaData['pessoa_uuid'] = $pessoa->uuid;
                $this->fisicaRepo->create($fisicaData);
            }

            if ($data['pf_pj'] === 'PJ' && isset($data['pessoa_juridica'])) {
                $juridicaData = $data['pessoa_juridica'];
                $juridicaData['uuid'] = (string) Str::uuid();
                $juridicaData['pessoa_uuid'] = $pessoa->uuid;
                $this->juridicaRepo->create($juridicaData);
            }

            // Criar especializações baseadas nas flags
            if ($data['posto'] ?? false) {
                $postoData = $data['pessoa_posto'] ?? [];
                $postoData['uuid'] = (string) Str::uuid();
                $postoData['pessoa_uuid'] = $pessoa->uuid;
                $this->postoRepo->create($postoData);
            }

            if ($data['transportadora'] ?? false) {
                $transportadoraData = $data['pessoa_transportadora'] ?? [];
                $transportadoraData['uuid'] = (string) Str::uuid();
                $transportadoraData['pessoa_uuid'] = $pessoa->uuid;
                $transportadoraData = $this->normalizeTransportadoraValidationData($transportadoraData);
                $this->transportadoraRepo->create($transportadoraData);
            }

            if ($data['motorista'] ?? false) {
                $motoristaData = $data['pessoa_motorista'] ?? [];
                $motoristaData['uuid'] = (string) Str::uuid();
                $motoristaData['pessoa_uuid'] = $pessoa->uuid;
                $this->motoristaRepo->create($motoristaData);
            }

            // Criar especialização sócio (apenas indica que a pessoa é um sócio)
            if ($data['socio'] ?? false) {
                $this->socioRepo->create([
                    'uuid' => (string) Str::uuid(),
                    'pessoa_uuid' => $pessoa->uuid,
                ]);
            }

            // Criar especialização empresa (apenas indica que a pessoa é uma empresa)
            if ($data['empresa'] ?? false) {
                $this->empresaRepo->create([
                    'uuid' => (string) Str::uuid(),
                    'pessoa_uuid' => $pessoa->uuid,
                    'ativo' => true,
                ]);
            }

            // Criar cliente
            if (isset($data['cliente']) && is_array($data['cliente'])) {
                $this->clienteRepo->create([
                    'uuid' => (string) Str::uuid(),
                    'pessoa_uuid' => $pessoa->uuid,
                    'financeiro_categoria_uuid' => $data['cliente']['financeiro_categoria_uuid'],
                    'ativo' => true,
                ]);
                // Atualizar flag na pessoa
                $pessoa->update(['cliente' => true]);
            }

            // Criar fornecedor
            if (isset($data['fornecedor']) && is_array($data['fornecedor'])) {
                $this->fornecedorRepo->create([
                    'uuid' => (string) Str::uuid(),
                    'pessoa_uuid' => $pessoa->uuid,
                    'financeiro_categoria_uuid' => $data['fornecedor']['financeiro_categoria_uuid'],
                    'ativo' => true,
                ]);
                // Atualizar flag na pessoa
                $pessoa->update(['fornecedor' => true]);
            }

            // Criar relacionamentos 1:N
            if (isset($data['enderecos'])) {
                foreach ($data['enderecos'] as $endereco) {
                    $endereco['uuid'] = (string) Str::uuid();
                    $endereco['pessoa_uuid'] = $pessoa->uuid;
                    $this->enderecoRepo->create($endereco);
                }
            }

            if (isset($data['telefones'])) {
                foreach ($data['telefones'] as $telefone) {
                    $telefone['uuid'] = (string) Str::uuid();
                    $telefone['pessoa_uuid'] = $pessoa->uuid;
                    $this->telefoneRepo->create($telefone);
                }
            }

            if (isset($data['emails'])) {
                foreach ($data['emails'] as $email) {
                    $email['uuid'] = (string) Str::uuid();
                    $email['pessoa_uuid'] = $pessoa->uuid;
                    $this->emailRepo->create($email);
                }
            }

            if (isset($data['contatos'])) {
                foreach ($data['contatos'] as $contato) {
                    $contato['uuid'] = (string) Str::uuid();
                    $contato['pessoa_uuid'] = $pessoa->uuid;
                    $this->contatoRepo->create($contato);
                }
            }

            if (isset($data['dados_bancarios'])) {
                foreach ($data['dados_bancarios'] as $dadoBancario) {
                    $dadoBancario['uuid'] = (string) Str::uuid();
                    $dadoBancario['pessoa_uuid'] = $pessoa->uuid;
                    $this->dadoBancarioRepo->create($dadoBancario);
                }
            }

            // Vincular sócios (quando PJ é criada já com sócios)
            if ($data['pf_pj'] === 'PJ' && isset($data['vinculos_socios'])) {
                foreach ($data['vinculos_socios'] as $vinculoData) {
                    $pessoaSocio = $this->pessoaRepo->findByUuid($vinculoData['pessoa_uuid']);
                    if (!$pessoaSocio) continue;
                    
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
                    
                    // Criar vínculo (usa qualificacao_socio_uuid diretamente)
                    $this->socioVinculoRepo->create([
                        'uuid' => (string) Str::uuid(),
                        'pessoa_juridica_uuid' => $pessoa->uuid,
                        'pessoa_socio_uuid' => $pessoaSocio->uuid,
                        'qualificacao_socio_uuid' => $vinculoData['qualificacao_socio_uuid'] ?? null,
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
