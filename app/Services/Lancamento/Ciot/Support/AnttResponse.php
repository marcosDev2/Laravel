<?php

namespace App\Services\Lancamento\Ciot\Support;

use Illuminate\Support\Arr;

final class AnttResponse
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public readonly array $payload,
        public readonly int $httpStatus,
    ) {
    }

    public function codigo(): ?string
    {
        return $this->findFirstValue([
            'codigoresposta',
            'codigoretorno',
            'codigo',
            'statuscode',
            'status',
        ]);
    }

    public function mensagem(): ?string
    {
        return $this->findFirstValue([
            'mensagem',
            'descricao',
            'msg',
            'detail',
            'message',
            'erro',
        ]);
    }

    public function protocolo(): ?string
    {
        return $this->findFirstValue([
            'protocoloantt',
            'numeroprotocolo',
            'protocolo',
        ]);
    }

    public function codigoVerificador(): ?string
    {
        return $this->findFirstValue([
            'codigoverificador',
            'codverificador',
            'verificador',
        ]);
    }

    public function isDeclaracaoSuccess(): bool
    {
        return $this->codigo() === '110';
    }

    public function isCancelamentoSuccess(): bool
    {
        return $this->codigo() === '110';
    }

    public function isEncerramentoSuccess(): bool
    {
        return $this->codigo() === '110';
    }

    public function isQuerySuccess(): bool
    {
        return in_array($this->codigo(), ['110', '111', '207'], true);
    }

    public function isContingency(): bool
    {
        return in_array($this->codigo(), ['108', '109'], true);
    }

    public function messageOr(string $fallback): string
    {
        $message = trim((string) ($this->mensagem() ?? ''));

        if ($message !== '') {
            return $message;
        }

        $raw = Arr::get($this->payload, 'raw');

        if (is_string($raw) && trim($raw) !== '') {
            return trim($raw);
        }

        return $fallback;
    }

    private function findFirstValue(array $candidateKeys): ?string
    {
        $normalizedCandidates = array_map(
            static fn (string $key) => self::normalizeKey($key),
            $candidateKeys
        );

        return $this->search($this->payload, $normalizedCandidates);
    }

    private function search(mixed $node, array $normalizedCandidates): ?string
    {
        if (! is_array($node)) {
            return null;
        }

        foreach ($node as $key => $value) {
            if (is_string($key) && in_array(self::normalizeKey($key), $normalizedCandidates, true) && ! is_array($value)) {
                $stringValue = trim((string) $value);

                if ($stringValue !== '') {
                    return $stringValue;
                }
            }
        }

        foreach ($node as $value) {
            $found = $this->search($value, $normalizedCandidates);

            if ($found !== null) {
                return $found;
            }
        }

        return null;
    }

    private static function normalizeKey(string $key): string
    {
        return strtolower((string) preg_replace('/[^a-z0-9]/i', '', $key));
    }
}
