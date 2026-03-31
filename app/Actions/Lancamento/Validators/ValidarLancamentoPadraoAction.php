<?php

namespace App\Actions\Lancamento\Validators;

use App\Actions\Lancamento\DTOs\LancamentoData;
use App\Repositories\Lancamento\LancamentoRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ValidarLancamentoPadraoAction
{
    public function __construct(
        private readonly LancamentoRepository $repository,
    ) {}

    public function execute(LancamentoData $data): LancamentoData
    {
        $usuarioUuid = $this->resolveUsuarioUuid();
        $produto = $this->repository->findProdutoServicoByUuid($data->produtoUuid);

        if ($produto === null || ! (bool) $produto->ativo) {
            throw new HttpException(422, 'O produto informado nao esta ativo.');
        }

        [$empresaUuid, $empresaCpfCnpj] = $this->resolveEmpresaFromContextOrPayload($data->empresaUuid);

        return $data->withResolvedContext(
            usuarioUuid: $usuarioUuid,
            empresaUuid: $empresaUuid,
            empresaCpfCnpj: $empresaCpfCnpj,
        );
    }

    private function resolveUsuarioUuid(): string
    {
        $authUser = Auth::guard('api')->user() ?? Auth::user();
        $usuarioUuid = $authUser?->uuid;

        if (! $usuarioUuid) {
            throw new HttpException(401, 'Usuario nao autenticado.');
        }

        return (string) $usuarioUuid;
    }

    /**
     * @return array{0:string,1:string}
     */
    private function resolveEmpresaFromContextOrPayload(?string $empresaUuid): array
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
