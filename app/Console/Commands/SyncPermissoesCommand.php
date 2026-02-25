<?php

namespace App\Console\Commands;

use App\Models\Autorizacao\Permissao;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Route;

class SyncPermissoesCommand extends Command
{
    protected $signature = 'permissao:sync {--dry-run : Mostra o que seria criado sem salvar}';

    protected $description = 'Sincroniza as permissões a partir das rotas da API registradas';

    /**
     * Prefixos de rota que não geram permissão.
     */
    protected array $ignorar = [
        'auth',
        'health',
        'up',
        'sanctum',
    ];

    public function handle(): int
    {
        $rotas = collect(Route::getRoutes()->getRoutes())
            ->filter(fn($route) => str_starts_with($route->uri(), 'api/'))
            ->map(function ($route) {
                $base = $this->extrairBase($route->uri());
                $metodos = collect($route->methods())
                    ->filter(fn($metodo) => in_array($metodo, ['GET', 'POST', 'PATCH', 'PUT', 'DELETE']))
                    ->values()
                    ->toArray();

                return compact('base', 'metodos');
            })
            ->filter(fn($item) => !empty($item['base']) && !$this->deveIgnorar($item['base']))
            ->flatMap(function ($item) {
                return collect($item['metodos'])->map(fn($metodo) => [
                    'base' => $item['base'],
                    'metodo' => $metodo,
                ]);
            })
            ->unique(fn($item) => $item['base'] . '|' . $item['metodo'])
            ->values();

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

    /**
     * Extrai o "base" de uma URI.
     * api/faturas/{id} → "faturas"
     * api/autorizacao/permissao-grupos/{id}/permissoes → "autorizacao/permissao-grupos/permissoes"
     */
    protected function extrairBase(string $uri): string
    {
        $path = preg_replace('#^api/#', '', $uri);

        $segments = collect(explode('/', $path))
            ->filter(fn($s) => !str_starts_with($s, '{'))
            ->values();

        return $segments->implode('/');
    }

    /**
     * Verifica se o prefixo deve ser ignorado.
     */
    protected function deveIgnorar(string $base): bool
    {
        foreach ($this->ignorar as $prefixo) {
            if (str_starts_with($base, $prefixo)) {
                return true;
            }
        }

        return false;
    }
}
