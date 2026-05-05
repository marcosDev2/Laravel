<?php

namespace App\Enums;

enum LancamentoStatus: string
{
    case PRE_LANCADO = 'P';
    case LANCADO = 'L';
    case APROVADO = 'A';
    case REPROVADO = 'R';
    case CANCELADO = 'C';
    case DIGITALIZACAO = 'D';
    case BLOQUEADO = 'B';

    public function label(): string
    {
        return match ($this) {
            self::PRE_LANCADO => 'Pré-lançado',
            self::LANCADO => 'Lançado',
            self::APROVADO => 'Aprovado',
            self::REPROVADO => 'Reprovado',
            self::CANCELADO => 'Cancelado',
            self::DIGITALIZACAO => 'Digitalização',
            self::BLOQUEADO => 'Bloqueado',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function allowedForAttachment(): array
    {
        return [
            self::LANCADO->value,
            self::REPROVADO->value,
            self::DIGITALIZACAO->value,
        ];
    }

    public static function canAttachFiles(string $status): bool
    {
        return in_array($status, self::allowedForAttachment(), true);
    }
}
