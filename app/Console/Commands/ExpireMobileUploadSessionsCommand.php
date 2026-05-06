<?php

namespace App\Console\Commands;

use App\Actions\Shared\MobileUploadSession\ExpireMobileUploadSessionsAction;
use Illuminate\Console\Command;
use Throwable;

class ExpireMobileUploadSessionsCommand extends Command
{
    protected $signature = 'mobile-upload:expire-sessions';

    protected $description = 'Expira sessoes pendentes de upload mobile cujo prazo ja venceu';

    public function __construct(
        private readonly ExpireMobileUploadSessionsAction $action,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        try {
            $expiredCount = $this->action->execute();
        } catch (Throwable $throwable) {
            report($throwable);
            $this->error('Falha ao expirar sessoes de upload mobile: '.$throwable->getMessage());

            return Command::FAILURE;
        }

        $this->info("Sessoes de upload mobile expiradas: {$expiredCount}.");

        return Command::SUCCESS;
    }
}
