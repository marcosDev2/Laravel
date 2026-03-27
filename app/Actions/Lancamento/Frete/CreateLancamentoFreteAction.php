<?php

namespace App\Actions\Lancamento\Frete;

use App\Enums\LancamentoBeneficiarioStatus;
use App\Enums\LancamentoStatus;
use App\Repositories\Faturamento\ConferenciaLogRepository;
use App\Repositories\Lancamento\LancamentoItemRepository;
use App\Repositories\Lancamento\LancamentoRepository;
use App\Services\Arquivos\ArquivoStorageService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

class CreateLancamentoFreteAction
{
    private const PRODUTO_FRETE_NOMES = ['DOCUMENTO DE FRETE', 'FRETE DIGITAL'];

    public function __construct(
        private readonly LancamentoRepository $lancamentoRepository,
        private readonly LancamentoItemRepository $lancamentoItemRepository,
        private readonly ConferenciaLogRepository $logRepository,
        private readonly ArquivoStorageService $arquivoStorageService
    ) {}

    public function execute(array $data): array
    {
        $usuarioUuid = $this->resolveUsuarioUuid();
        [$empresaUuid, $empresaCpfCnpj] = $this->resolveEmpresaFromContextOrPayload($data);

        $empresa = DB::table('crm.empresa as e')
            ->join('crm.pessoa as p', 'p.uuid', '=', 'e.pessoa_uuid')
            ->where('e.uuid', $empresaUuid)
            ->where('e.ativo', true)
            ->where('p.ativo', true)
            ->select(['e.pessoa_uuid', 'p.cpf_cnpj'])
            ->first();

        if (! $empresa) {
            throw new HttpException(422, 'Essa empresa nao esta ativa!');
        }

        $transportadora = DB::table('crm.transportadora as t')
            ->join('crm.pessoa as p', 'p.uuid', '=', 't.pessoa_uuid')
            ->where('t.pessoa_uuid', $data['transportadora_uuid'])
            ->where('p.ativo', true)
            ->select(['t.pessoa_uuid'])
            ->first();

        if (! $transportadora) {
            throw new HttpException(422, 'Essa transportadora nao esta ativa!');
        }

        $temArquivos = ! empty($data['arquivos']);
        $valor = isset($data['valor']) && $data['valor'] !== null ? (float) $data['valor'] : 0.0;

        $isRodobras = DB::table('crm.juridica')
            ->where('pessoa_uuid', $empresa->pessoa_uuid)
            ->whereRaw('nome_fantasia ilike ?', ['%RODOBRAS%'])
            ->exists();

        $duplicateUuid = $this->lancamentoRepository->existsDuplicate(
            $data['transportadora_uuid'],
            $data['numero_doc'],
            $data['tipo_documento_uuid'],
            $valor,
            $isRodobras
        );

        if ($duplicateUuid) {
            throw new HttpException(422, 'Documento ja cadastrado.');
        }

        $status = $temArquivos ? LancamentoStatus::LANCADO->value : LancamentoStatus::DIGITALIZACAO->value;
        $token = Str::uuid()->toString();
        $now = now();

        $produtoUuid = $this->resolveProdutoFreteUuid();

        return DB::transaction(function () use ($data, $empresaUuid, $empresaCpfCnpj, $produtoUuid, $usuarioUuid, $temArquivos, $status, $token, $valor, $now) {
            $lancamentoUuid = $this->lancamentoRepository->createLancamento([
                'numero_doc' => $data['numero_doc'],
                'produto_uuid' => $produtoUuid,
            ]);

            $item = $this->lancamentoItemRepository->createItem([
                'valor' => $valor,
                'data' => $now->toDateString(),
                'peso_chegada' => $data['peso_chegada'] ?? null,
                'lancamento_beneficiario_status' => LancamentoBeneficiarioStatus::DISPONIVEL->value,
                'lancamento_status' => $status,
                'conferido' => false,
                'cnpj_cpf_beneficiario' => $empresaCpfCnpj,
                'token' => $token,
                'tipo_documento_uuid' => $data['tipo_documento_uuid'],
                'empresa_uuid' => $empresaUuid,
                'transportadora_uuid' => $data['transportadora_uuid'],
                'lancamento_uuid' => $lancamentoUuid,
            ]);

            if ($temArquivos) {
                $arquivos = $this->arquivoStorageService->storeMany($data['arquivos'], [
                    'context' => 'doc-frete',
                    'ref_type' => 'lancamento-item',
                    'ref_id' => $item->uuid,
                ]);

                foreach ($arquivos as $arquivo) {
                    DB::table('lancamento.lancamento_anexos')->insert([
                        'uuid' => Str::uuid()->toString(),
                        'parcelamento_serial' => $data['numero_doc'],
                        'data_anexo' => $now->toDateString(),
                        'usuario_anexo' => $usuarioUuid,
                        'anexo' => $arquivo['stored_name'],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }

            $this->logRepository->create([
                'lancamento_item_uuid' => $item->uuid,
                'usuario_uuid' => $usuarioUuid,
                'acao' => 'CADASTRAR',
                'mudancas' => [
                    'numero_doc' => $data['numero_doc'],
                    'produto_uuid' => $produtoUuid,
                    'empresa_uuid' => $empresaUuid,
                    'transportadora_uuid' => $data['transportadora_uuid'],
                    'tipo_documento_uuid' => $data['tipo_documento_uuid'],
                    'valor' => $valor,
                    'peso_chegada' => $data['peso_chegada'] ?? null,
                    'lancamento_status' => $status,
                    'lancamento_beneficiario_status' => LancamentoBeneficiarioStatus::DISPONIVEL->value,
                ],
            ]);

            return [
                'sucesso' => 'Documento lancado com sucesso!',
                'lancamento_uuid' => $item->uuid,
            ];
        });
    }

    private function resolveUsuarioUuid(): string
    {
        $authUser = Auth::guard('api')->user() ?? Auth::user();
        $usuarioUuid = $authUser?->uuid;

        if (! $usuarioUuid) {
            throw new HttpException(401, 'Usuario nao autenticado.');
        }

        return $usuarioUuid;
    }

    private function resolveProdutoFreteUuid(): string
    {
        $produtoUuid = DB::table('comercial.produto_servicos')
            ->where('ativo', true)
            ->whereIn(DB::raw('upper(nome)'), self::PRODUTO_FRETE_NOMES)
            ->orderByRaw("case when upper(nome) = 'DOCUMENTO DE FRETE' then 0 else 1 end")
            ->orderBy('nome')
            ->value('uuid');

        if (! $produtoUuid) {
            throw new HttpException(422, 'O produto padrao de frete nao esta disponivel.');
        }

        return $produtoUuid;
    }

    /**
     * @return array{0:string,1:string}
     */
    private function resolveEmpresaFromContextOrPayload(array $data): array
    {
        $context = $this->currentContext();

        if ($context !== null) {
            $empresa = DB::table('crm.empresa as e')
                ->join('crm.pessoa as p', 'p.uuid', '=', 'e.pessoa_uuid')
                ->where('p.uuid', $context)
                ->where('e.ativo', true)
                ->where('p.ativo', true)
                ->select(['e.uuid as empresa_uuid', 'p.cpf_cnpj'])
                ->first();

            if ($empresa) {
                return [(string) $empresa->empresa_uuid, (string) $empresa->cpf_cnpj];
            }

            throw new HttpException(422, 'Nao foi possivel resolver a empresa do posto a partir do contexto ativo.');
        }

        $empresaUuid = $data['empresa_uuid'] ?? null;

        if (! is_string($empresaUuid) || $empresaUuid === '') {
            throw new HttpException(422, 'A empresa e obrigatoria quando nao houver contexto de posto ativo.');
        }

        $empresa = DB::table('crm.empresa as e')
            ->join('crm.pessoa as p', 'p.uuid', '=', 'e.pessoa_uuid')
            ->where('e.uuid', $empresaUuid)
            ->where('e.ativo', true)
            ->where('p.ativo', true)
            ->select(['e.uuid as empresa_uuid', 'p.cpf_cnpj'])
            ->first();

        if (! $empresa) {
            throw new HttpException(422, 'Essa empresa nao esta ativa!');
        }

        return [(string) $empresa->empresa_uuid, (string) $empresa->cpf_cnpj];
    }

    private function currentContext(): ?string
    {
        $authUser = Auth::guard('api')->user() ?? Auth::user();
        $token = $authUser?->currentAccessToken();

        if ($token === null) {
            return null;
        }

        if ($token->contexto_tipo_pessoa !== 'posto' || blank($token->contexto_pessoa_uuid)) {
            return null;
        }

        return (string) $token->contexto_pessoa_uuid;
    }
}
