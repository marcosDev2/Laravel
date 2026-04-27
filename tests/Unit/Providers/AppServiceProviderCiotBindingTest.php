<?php

namespace Tests\Unit\Providers;

use App\Services\Lancamento\Ciot\AnttCiotGateway;
use App\Services\Lancamento\Ciot\AnttGateway;
use App\Services\Lancamento\Ciot\Contracts\AnttGatewayInterface;
use App\Services\Lancamento\Ciot\Contracts\CiotGatewayInterface;
use Tests\TestCase;

class AppServiceProviderCiotBindingTest extends TestCase
{
    public function test_app_service_provider_binds_real_antt_gateways(): void
    {
        $this->assertInstanceOf(AnttGateway::class, $this->app->make(AnttGatewayInterface::class));
        $this->assertInstanceOf(AnttCiotGateway::class, $this->app->make(CiotGatewayInterface::class));
    }
}
