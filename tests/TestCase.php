<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        
        // Desabilita middlewares de autenticação para testes
        $this->withoutMiddleware([
            \Illuminate\Auth\Middleware\Authenticate::class,
            'auth:sanctum',
            'permissao',
        ]);
    }
}
