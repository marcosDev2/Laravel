<?php

namespace Tests\Feature\Comercial;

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
}
