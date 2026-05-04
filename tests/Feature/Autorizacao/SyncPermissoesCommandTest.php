<?php

namespace Tests\Feature\Autorizacao;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class SyncPermissoesCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_dry_run_ignores_mobile_self_service_routes_but_keeps_mobile_admin_routes(): void
    {
        Artisan::call('permissao:sync', [
            '--dry-run' => true,
        ]);

        $output = Artisan::output();

        $this->assertStringNotContainsString("[NEW] POST MOBILE-REGISTER-INIT/PESSOA-FISICA/TOKEN\n", $output);
        $this->assertStringNotContainsString("[NEW] GET MOBILE-REGISTER-INIT/DOCUMENTOS-REQUERIDOS\n", $output);
        $this->assertStringNotContainsString("[NEW] GET MOBILE-REGISTER-INIT/CADASTRO-REPROVADO/ME\n", $output);
        $this->assertStringNotContainsString("[NEW] GET MOBILE-REGISTER-INIT/ME/DADOS-BANCARIOS\n", $output);
        $this->assertStringNotContainsString("[NEW] PATCH MOBILE-REGISTER-INIT/ME/DADOS-BANCARIOS\n", $output);
        $this->assertStringNotContainsString("[NEW] GET MOBILE-REGISTER-INIT/ME/PIX\n", $output);
        $this->assertStringNotContainsString("[NEW] PATCH MOBILE-REGISTER-INIT/ME/PIX\n", $output);
        $this->assertStringContainsString("[NEW] GET MOBILE-REGISTER-INIT/USUARIOS\n", $output);
        $this->assertStringContainsString("[NEW] PATCH MOBILE-REGISTER-INIT/USUARIOS/ANALISE\n", $output);
        $this->assertStringContainsString("[NEW] GET MOBILE-REGISTER-INIT/DOCUMENTOS-REQUERIDOS-ADMIN\n", $output);
    }
}
