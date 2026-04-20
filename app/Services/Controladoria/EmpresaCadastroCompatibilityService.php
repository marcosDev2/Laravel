<?php

namespace App\Services\Controladoria;

use App\Repositories\Controladoria\CentroDeCustoRepository;
use App\Repositories\Controladoria\HistoricoRepository;
use App\Repositories\Controladoria\PlanoDeContaRepository;
use DomainException;

class EmpresaCadastroCompatibilityService
{
    public function __construct(
        private readonly HistoricoRepository $historicoRepository,
        private readonly CentroDeCustoRepository $centroDeCustoRepository,
        private readonly PlanoDeContaRepository $planoDeContaRepository,
    ) {
    }

    /**
     * @return array<int, string>
     */
    public function normalizeUuidPessoas(mixed $input): array
    {
        if ($input === null) {
            return [];
        }

        if (is_string($input)) {
            $input = str_contains($input, ',')
                ? array_map('trim', explode(',', $input))
                : [trim($input)];
        }

        if (!is_array($input)) {
            return [];
        }

        return array_values(array_unique(array_filter(
            $input,
            static fn ($uuid): bool => is_string($uuid) && trim($uuid) !== ''
        )));
    }

    /**
     * @param  array<int, string>  $uuidPessoas
     */
    public function assertHistoricoSupportsEmpresas(string $historicoUuid, array $uuidPessoas, string $label = 'Histórico'): void
    {
        $uuidPessoas = $this->normalizeUuidPessoas($uuidPessoas);
        if ($uuidPessoas === []) {
            return;
        }

        if (!$this->historicoRepository->supportsAllUuidPessoas($historicoUuid, $uuidPessoas)) {
            throw new DomainException($this->buildMessage($label, count($uuidPessoas)));
        }
    }

    /**
     * @param  array<int, string>  $uuidPessoas
     */
    public function assertCentroDeCustoSupportsEmpresas(string $centroDeCustoUuid, array $uuidPessoas, string $label = 'Centro de custo'): void
    {
        $uuidPessoas = $this->normalizeUuidPessoas($uuidPessoas);
        if ($uuidPessoas === []) {
            return;
        }

        if (!$this->centroDeCustoRepository->supportsAllUuidPessoas($centroDeCustoUuid, $uuidPessoas)) {
            throw new DomainException($this->buildMessage($label, count($uuidPessoas)));
        }
    }

    /**
     * @param  array<int, string>  $uuidPessoas
     */
    public function assertPlanoSupportsEmpresas(
        string $planoUuid,
        array $uuidPessoas,
        string $label = 'Conta',
        ?bool $requireContaFluxo = null
    ): void {
        $uuidPessoas = $this->normalizeUuidPessoas($uuidPessoas);
        if ($uuidPessoas === []) {
            return;
        }

        if (!$this->planoDeContaRepository->supportsAllUuidPessoas($planoUuid, $uuidPessoas, $requireContaFluxo)) {
            throw new DomainException($this->buildMessage($label, count($uuidPessoas)));
        }
    }

    private function buildMessage(string $label, int $empresaCount): string
    {
        return $empresaCount > 1
            ? "{$label} informado não é compatível com todas as empresas selecionadas."
            : "{$label} informado não é compatível com a empresa selecionada.";
    }
}
