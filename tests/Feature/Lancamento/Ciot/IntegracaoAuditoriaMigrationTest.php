<?php

namespace Tests\Feature\Lancamento\Ciot;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class IntegracaoAuditoriaMigrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Config::set('database.audit_connection', (string) config('database.default'));
        Schema::dropIfExists('integracao_auditorias');
    }

    public function test_migration_creates_integracao_auditorias_on_audit_connection(): void
    {
        $migration = require base_path('database/migrations/2026_04_30_120000_create_integracao_auditorias_table.php');
        $migration->up();

        $this->assertTrue(Schema::hasTable('integracao_auditorias'));
    }
}
