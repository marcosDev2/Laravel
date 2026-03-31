<?php

namespace App\Actions\Lancamento\Produtos\Frete;

use App\Actions\Lancamento\DTOs\LancamentoData;
use App\Repositories\Lancamento\LancamentoRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class FreteLancamentoValidator
{
    public function __construct(
        private readonly LancamentoRepository $repository,
    ) {}

    public function execute(LancamentoData $data): void
    {
        $this->validateEmpresaAtiva($data->empresaUuid);
        $this->validateTransportadoraAtiva($data->transportadoraUuid);
        $this->validateValorEPeso($data);
        $this->validateDuplicate($data);
    }

    private function validateEmpresaAtiva(?string $empresaUuid): void
    {
        $empresa = DB::table('crm.empresa as e')
            ->join('crm.pessoa as p', 'p.uuid', '=', 'e.pessoa_uuid')
            ->where('e.uuid', $empresaUuid)
            ->where('e.ativo', true)
            ->where('p.ativo', true)
            ->select(['e.uuid'])
            ->first();

        if (! $empresa) {
            throw new HttpException(422, 'Essa empresa nao esta ativa!');
        }
    }

    private function validateTransportadoraAtiva(?string $transportadoraUuid): void
    {
        $transportadora = DB::table('crm.transportadora as t')
            ->join('crm.pessoa as p', 'p.uuid', '=', 't.pessoa_uuid')
            ->where('t.pessoa_uuid', $transportadoraUuid)
            ->where('p.ativo', true)
            ->select(['t.pessoa_uuid'])
            ->first();

        if (! $transportadora) {
            throw new HttpException(422, 'Essa transportadora nao esta ativa!');
        }
    }

    private function validateDuplicate(LancamentoData $data): void
    {
        $isRodobras = DB::table('crm.juridica')
            ->join('crm.empresa as e', 'e.pessoa_uuid', '=', 'crm.juridica.pessoa_uuid')
            ->where('e.uuid', $data->empresaUuid)
            ->whereRaw('nome_fantasia ilike ?', ['%RODOBRAS%'])
            ->exists();

        $duplicateUuid = $this->repository->existsDuplicate(
            (string) $data->transportadoraUuid,
            $data->numeroDoc,
            (string) $data->tipoDocumentoUuid,
            $data->valor,
            $isRodobras,
        );

        if ($duplicateUuid) {
            throw new HttpException(422, 'Documento ja cadastrado.');
        }
    }

    private function validateValorEPeso(LancamentoData $data): void
    {
        $tipoDocumentoUuid = $data->tipoDocumentoUuid;
        $temArquivos = $data->arquivos !== [];

        if ($temArquivos && $data->valor === null) {
            throw ValidationException::withMessages([
                'valor' => ['O valor e obrigatorio quando ha arquivos anexados.'],
            ]);
        }

        $sigla = DB::table('faturamento.tipo_documento')
            ->where('uuid', $tipoDocumentoUuid)
            ->value('sigla');

        if (! is_string($sigla) || $sigla === '') {
            return;
        }

        $isSaldo = strtoupper($sigla) === 'SD';
        $errors = [];

        if ($isSaldo) {
            if ($data->pesoChegada === null) {
                $errors['peso_chegada'][] = 'O peso de chegada e obrigatorio quando o tipo do documento e saldo.';
            }

            if ($data->valor !== null && $data->valor > 25000) {
                $errors['valor'][] = 'O valor maximo para documento saldo e R$ 25.000,00.';
            }
        } else {
            if ($data->pesoChegada !== null) {
                $errors['peso_chegada'][] = 'Peso de chegada so e permitido quando o tipo do documento e saldo.';
            }

            if ($data->valor !== null && $data->valor > 35000) {
                $errors['valor'][] = 'O valor maximo para este tipo de documento e R$ 35.000,00.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }
}
