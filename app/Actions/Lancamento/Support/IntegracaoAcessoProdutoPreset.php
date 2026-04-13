<?php

namespace App\Actions\Lancamento\Support;

use Symfony\Component\HttpKernel\Exception\HttpException;

final class IntegracaoAcessoProdutoPreset
{
    /**
     * @return array{produto_codigo:string,abilities:array<int,string>,required_parametros:array<int,string>}|null
     */
    public static function forCodigo(?string $codigo): ?array
    {
        return match (self::normalize($codigo)) {
            'CIOT' => [
                'produto_codigo' => 'CIOT',
                'abilities' => ['lancamento.ciot.store'],
                'required_parametros' => ['contratante_rntrc'],
            ],
            default => null,
        };
    }

    /**
     * @return array<int, string>
     */
    public static function abilities(string $codigo): array
    {
        return self::resolve($codigo)['abilities'];
    }

    public static function validateParametrosOrFail(string $codigo, array $parametros): void
    {
        $preset = self::resolve($codigo);

        foreach ($preset['required_parametros'] as $key) {
            if (! filled(data_get($parametros, $key))) {
                throw new HttpException(
                    422,
                    "O parametro '{$key}' e obrigatorio para o produto {$preset['produto_codigo']}."
                );
            }
        }

        if ($preset['produto_codigo'] === 'CIOT') {
            $rntrc = preg_replace('/\D/', '', (string) data_get($parametros, 'contratante_rntrc', ''));

            if (! preg_match('/^\d{8,9}$/', $rntrc)) {
                throw new HttpException(422, "O parametro 'contratante_rntrc' e invalido.");
            }
        }
    }

    public static function normalize(?string $codigo): string
    {
        return strtoupper(trim((string) $codigo));
    }

    /**
     * @return array{produto_codigo:string,abilities:array<int,string>,required_parametros:array<int,string>}
     */
    private static function resolve(?string $codigo): array
    {
        $preset = self::forCodigo($codigo);

        if ($preset === null) {
            throw new HttpException(422, 'Produto nao suportado para acesso de integracao.');
        }

        return $preset;
    }
}
