<?php

namespace App\Console\Commands;

use App\Models\Autorizacao\Permissao;
use App\Services\Autorizacao\PermissionRouteService;
use Illuminate\Console\Command;

class SyncPermissoesCommand extends Command
{
    protected $signature = 'permissao:sync {--dry-run : Mostra o que seria criado sem salvar}';

    protected $description = 'Sincroniza as permissões a partir das rotas da API registradas';

    public function __construct(
        private readonly PermissionRouteService $permissionRouteService,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $rotas = $this->permissionRouteService->registeredPermissionPairs();

        $criadas = 0;
        $existentes = 0;

        foreach ($rotas as $rota) {
            $base = mb_strtoupper($rota['base']);
            $metodo = mb_strtoupper($rota['metodo']);

            $existe = Permissao::where('base', $base)
                ->where('metodo', $metodo)
                ->whereNull('campo')
                ->exists();

            if ($existe) {
                $existentes++;
                continue;
            }

            if ($this->option('dry-run')) {
                $this->line("  [NEW] {$metodo} {$base}");
                $criadas++;
                continue;
            }

            Permissao::create([
                'base' => $base,
                'metodo' => $metodo,
                'campo' => null,
            ]);

            $this->line("  ✔ {$metodo} {$base}");
            $criadas++;
        }

        $this->newLine();
        $this->info("Resultado: {$criadas} criadas, {$existentes} já existiam.");

        if ($this->option('dry-run')) {
            $this->warn('Modo dry-run — nada foi salvo no banco.');
        }

        return Command::SUCCESS;
    }
}
