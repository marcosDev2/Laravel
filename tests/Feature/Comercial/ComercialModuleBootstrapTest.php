<?php

namespace Tests\Feature\Comercial;

use Illuminate\Http\Request;
use Tests\TestCase;

class ComercialModuleBootstrapTest extends TestCase
{
    public function test_pgsql_search_path_includes_comercial_schema(): void
    {
        $searchPath = config('database.connections.pgsql.search_path');

        $this->assertIsString($searchPath);
        $this->assertContains('comercial', array_map('trim', explode(',', $searchPath)));
    }

    public function test_health_route_returns_module_metadata(): void
    {
        $response = $this->getJson('/api/comercial/health');

        $response->assertOk()
            ->assertJson([
                'module' => 'Comercial',
                'schema' => 'comercial',
                'status' => 'ok',
            ]);
    }

    public function test_comercial_routes_are_protected_by_auth_sanctum(): void
    {
        $route = app('router')->getRoutes()->match(
            Request::create('/api/comercial/health', 'GET')
        );

        $this->assertContains('auth:sanctum', $route->gatherMiddleware());
    }
}
