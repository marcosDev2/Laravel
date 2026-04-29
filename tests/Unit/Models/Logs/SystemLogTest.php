<?php

namespace Tests\Unit\Models\Logs;

use App\Models\Logs\SystemLog;
use Tests\TestCase;

class SystemLogTest extends TestCase
{
    public function test_it_uses_the_configured_audit_connection(): void
    {
        config()->set('database.audit_connection', 'pgsql');
        $this->assertSame('pgsql', (new SystemLog())->getConnectionName());

        config()->set('database.audit_connection', 'pgsql_audit');
        $this->assertSame('pgsql_audit', (new SystemLog())->getConnectionName());
    }
}
