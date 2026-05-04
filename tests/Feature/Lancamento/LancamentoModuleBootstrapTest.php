<?php

namespace Tests\Feature\Lancamento;

use Illuminate\Http\Request;
use Tests\TestCase;

class LancamentoModuleBootstrapTest extends TestCase
{
    public function test_pgsql_search_path_includes_lancamento_schema(): void
    {
        $searchPath = config('database.connections.pgsql.search_path');

        $this->assertIsString($searchPath);
        $this->assertContains('lancamento', array_map('trim', explode(',', $searchPath)));
    }

    public function test_health_route_returns_module_metadata(): void
    {
        $response = $this->getJson('/api/lancamento/health');

        $response->assertOk()
            ->assertJson([
                'module' => 'Lancamento',
                'schema' => 'lancamento',
                'status' => 'ok',
            ]);
    }

    public function test_lancamento_routes_are_protected_by_auth_sanctum(): void
    {
        $route = app('router')->getRoutes()->match(
            Request::create('/api/lancamento/health', 'GET')
        );

        $this->assertContains('auth:sanctum', $route->gatherMiddleware());
    }

    public function test_ciot_emission_route_uses_integracao_access_middleware(): void
    {
        $route = app('router')->getRoutes()->match(
            Request::create('/api/lancamento/ciot', 'POST')
        );

        $this->assertSame('api/lancamento/ciot', $route->uri());
        $this->assertContains('integracao.access:CIOT,lancamento.ciot.store', $route->gatherMiddleware());
    }

    public function test_ciot_read_route_uses_integracao_access_middleware(): void
    {
        $route = app('router')->getRoutes()->match(
            Request::create('/api/lancamento/ciot/123456', 'GET')
        );

        $this->assertSame('api/lancamento/ciot/{ciot_numero}', $route->uri());
        $this->assertContains('integracao.access:CIOT,lancamento.ciot.read', $route->gatherMiddleware());
    }

    public function test_ciot_cancel_route_uses_integracao_access_middleware(): void
    {
        $route = app('router')->getRoutes()->match(
            Request::create('/api/lancamento/ciot/123456/cancelar', 'POST')
        );

        $this->assertSame('api/lancamento/ciot/{ciot_numero}/cancelar', $route->uri());
        $this->assertContains('integracao.access:CIOT,lancamento.ciot.cancel', $route->gatherMiddleware());
    }

    public function test_ciot_close_route_uses_integracao_access_middleware(): void
    {
        $route = app('router')->getRoutes()->match(
            Request::create('/api/lancamento/ciot/123456/encerrar', 'POST')
        );

        $this->assertSame('api/lancamento/ciot/{ciot_numero}/encerrar', $route->uri());
        $this->assertContains('integracao.access:CIOT,lancamento.ciot.close', $route->gatherMiddleware());
    }

    public function test_legacy_integracao_acessos_routes_are_unavailable(): void
    {
        $this->getJson('/api/lancamento/integracao-acessos')->assertNotFound();
        $this->postJson('/api/lancamento/integracao-acessos', [])->assertNotFound();
    }
}
