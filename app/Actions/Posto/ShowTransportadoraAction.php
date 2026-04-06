<?php

namespace App\Actions\Posto;

use App\Repositories\Crm\TransportadoraRepository;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ShowTransportadoraAction
{
    public function __construct(
        private readonly TransportadoraRepository $transportadoraRepository,
    ) {
    }

    public function execute(string $cpfCnpj): array
    {
        $cpfCnpj = preg_replace('/\D/', '', $cpfCnpj) ?? $cpfCnpj;

        $transportadora = $this->transportadoraRepository->findByCpfCnpj($cpfCnpj);

        if ($transportadora === null) {
            throw new HttpException(404, 'Transportadora nao encontrada.');
        }

        $pessoa = $transportadora->pessoa;

        if ($pessoa === null) {
            throw new HttpException(404, 'Transportadora nao encontrada.');
        }

        return [
            'transportadora_uuid' => $transportadora->pessoa_uuid,
            'razao_social_transportadora' => $pessoa->nome,
            'cnpj_transportadora' => $pessoa->cpf_cnpj,
            'status_atividade' => $pessoa->ativo ? 'A' : 'I',
            //TODO: validacao quando o limite estiver disponivel
            'limite' => 0.1,
            'validacao' => null,
            'saldo' => null,
        ];
    }
}
