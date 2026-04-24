<?php

namespace Tests\Feature\Lancamento\Ciot;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CiotSchemaMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_ciot_persistence_uses_generic_integration_table(): void
    {
        $this->assertTrue(Schema::hasTable('lancamento.lancamento_integracao'));
        $this->assertFalse(Schema::hasTable('lancamento.lancamento_detalhado_ciot'));
    }
}
