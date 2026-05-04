<?php

namespace App\Traits;

trait UppercaseAttributes
{
    protected array $uppercaseIgnore = ['email', 'password', 'anexo', 'dados_envio'];

    public static function bootUppercaseAttributes()
    {
        static::saving(function ($model) {
            foreach ($model->getAttributes() as $key => $value) {
                $normalizedKey = strtolower((string) $key);
                $isUuidAttribute = str_contains($normalizedKey, 'uuid');
                $ignore = array_map('strtolower', $model->uppercaseIgnore ?? []);

                if (
                    is_string($value) &&
                    !$isUuidAttribute &&
                    !in_array($normalizedKey, $ignore, true)
                ) {
                    $model->$key = mb_strtoupper($value);
                }
            }
        });
    }
}
