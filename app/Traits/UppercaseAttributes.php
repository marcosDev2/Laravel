<?php

namespace App\Traits;

trait UppercaseAttributes
{
    protected array $uppercaseIgnore = ['email', 'password'];

    public static function bootUppercaseAttributes()
    {
        static::saving(function ($model) {
            foreach ($model->getAttributes() as $key => $value) {
                $isUuidAttribute = stripos($key, 'uuid') !== false;

                if (
                    is_string($value) &&
                    !$isUuidAttribute &&
                    !in_array($key, $model->uppercaseIgnore ?? [], true)
                ) {
                    $model->$key = mb_strtoupper($value);
                }
            }
        });
    }
}
