<?php

namespace App\Console\Commands;

use App\Services\Email\BulkEmailService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Simula uma campanha interna para validar filas e workers do módulo de e-mail.
 *
 * Salvaguardas:
 * - exige mailer seguro por padrão
 * - exige fila assíncrona
 * - bloqueia produção sem --force
 * - limita quantidade máxima de destinatários fake
 */
class SimulateEmailCampaignCommand extends Command
{
    private const DEFAULT_COUNT = 10;

    private const MAX_COUNT = 100;

    private const SAFE_RECIPIENT_DOMAIN = 'example.test';

    private const SAFE_SENDER_FALLBACK = 'no-reply@example.test';

    /**
     * @var array<int, string>
     */
    private array $safeMailers = ['log', 'array'];

    /**
     * @var array<int, string>
     */
    private array $safeEnvironments = ['local', 'development', 'testing'];

    protected $signature = 'email:simulate-campaign
        {--count=10 : Quantidade de destinatários fake}
        {--subject=Teste de campanha : Assunto da campanha simulada}
        {--dry-run : Apenas valida e mostra o payload sem persistir ou enfileirar}
        {--force : Permite executar mesmo em ambiente de produção}';

    protected $description = 'Simula uma campanha de e-mail e despacha um SendEmailJob por destinatário';

    public function __construct(
        private readonly BulkEmailService $bulkEmailService
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $count = $this->sanitizeCount((int) $this->option('count'));

        if ($this->guardEnvironment($count) !== Command::SUCCESS) {
            return Command::FAILURE;
        }

        $payload = $this->buildPayload($count);

        if ($this->option('dry-run')) {
            $this->renderDryRun($payload);

            return Command::SUCCESS;
        }

        try {
            $summary = $this->bulkEmailService->dispatch($payload);
        } catch (ValidationException $exception) {
            $this->error('Payload inválido para a campanha simulada.');

            foreach ($exception->errors() as $field => $messages) {
                foreach ($messages as $message) {
                    $this->line(sprintf('%s: %s', $field, $message));
                }
            }

            return Command::FAILURE;
        } catch (Throwable $throwable) {
            report($throwable);
            $this->error('Falha ao criar campanha simulada: ' . $throwable->getMessage());

            return Command::FAILURE;
        }

        $this->info('Campanha simulada criada com sucesso.');
        $this->line('Environment: ' . App::environment());
        $this->line('Queue Connection: ' . config('queue.default'));
        $this->line('Mail Mailer: ' . config('mail.default'));
        $this->line('Campaign ID: ' . $summary['campaign_id']);
        $this->line('Campaign UUID: ' . $summary['campaign_uuid']);
        $this->line('Correlation ID: ' . $summary['correlation_id']);
        $this->line('Recipients: ' . $summary['total_recipients']);
        $this->line('Queued: ' . $summary['queued']);
        $this->line('Suppressed: ' . $summary['suppressed']);
        $this->newLine();
        $this->comment('Use o worker das filas de e-mail para processar os jobs enfileirados.');

        return Command::SUCCESS;
    }

    /**
     * Impede execução insegura em ambientes sensíveis.
     */
    private function guardEnvironment(int $count): int
    {
        if (!App::environment($this->safeEnvironments) && !$this->option('force')) {
            $this->error('Execução permitida apenas em ambientes seguros. Use --force para sobrescrever conscientemente.');

            return Command::FAILURE;
        }

        if ($count > self::MAX_COUNT) {
            $this->error(sprintf('Quantidade máxima permitida para simulação: %d destinatários.', self::MAX_COUNT));

            return Command::FAILURE;
        }

        if (!in_array((string) config('mail.default'), $this->safeMailers, true)) {
            $this->error(sprintf(
                'Mailer inseguro para simulação. Configure MAIL_MAILER como %s.',
                implode(' ou ', $this->safeMailers)
            ));

            return Command::FAILURE;
        }

        if ((string) config('queue.default') === 'sync') {
            $this->error('QUEUE_CONNECTION=sync não testa workers. Use uma fila assíncrona, como redis.');

            return Command::FAILURE;
        }

        if (!$this->isSafeSenderAddress((string) config('mail.from.address'))) {
            $this->error('MAIL_FROM_ADDRESS deve usar domínio seguro de teste, como *.test ou *.invalid.');

            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }

    /**
     * Monta o payload padrão da campanha simulada.
     *
     * @return array<string, mixed>
     */
    private function buildPayload(int $count): array
    {
        $correlationId = (string) Str::uuid();
        $senderAddress = $this->resolveSenderAddress();
        $subject = $this->sanitizeSubject((string) $this->option('subject'));
        $runToken = Str::lower(Str::random(8));

        return [
            'name' => 'Simulacao de Campanha Interna',
            'correlation_id' => $correlationId,
            'sender' => [
                'name' => config('mail.from.name', config('app.name')),
                'email' => $senderAddress,
                'reply_to_email' => $senderAddress,
            ],
            'subject' => $subject,
            'content' => [
                'html' => '<h1>Campanha de teste</h1><p>Este e-mail foi gerado por uma simulacao interna controlada.</p>',
                'text' => 'Campanha de teste. Este e-mail foi gerado por uma simulacao interna controlada.',
            ],
            'recipients' => $this->fakeRecipients($count, $runToken),
        ];
    }

    /**
     * Mostra um resumo seguro sem persistir ou enfileirar.
     *
     * @param  array<string, mixed>  $payload
     */
    private function renderDryRun(array $payload): void
    {
        $this->info('Dry-run concluído. Nenhum registro foi persistido e nenhum job foi enfileirado.');
        $this->line('Environment: ' . App::environment());
        $this->line('Queue Connection: ' . config('queue.default'));
        $this->line('Mail Mailer: ' . config('mail.default'));
        $this->line('Correlation ID: ' . $payload['correlation_id']);
        $this->line('Subject: ' . $payload['subject']);
        $this->line('Recipients: ' . count($payload['recipients']));
        $this->line('Sender: ' . $payload['sender']['email']);

        $sample = array_slice($payload['recipients'], 0, min(3, count($payload['recipients'])));
        $this->newLine();
        $this->comment('Amostra de destinatários:');

        foreach ($sample as $recipient) {
            $this->line(sprintf('- %s <%s>', $recipient['name'], $recipient['email']));
        }
    }

    /**
     * Gera destinatários fake com domínio seguro para testes.
     *
     * @return array<int, array<string, mixed>>
     */
    private function fakeRecipients(int $count, string $runToken): array
    {
        $recipients = [];

        for ($index = 1; $index <= $count; $index++) {
            $recipients[] = [
                'email' => sprintf('queue-test-%s-%d@%s', $runToken, $index, self::SAFE_RECIPIENT_DOMAIN),
                'name' => sprintf('Queue Test %d', $index),
                'source' => 'artisan_simulation',
                'contact_origin' => 'internal_test_command',
                'metadata' => [
                    'sequence' => $index,
                    'run_token' => $runToken,
                    'generated_by' => static::class,
                    'environment' => App::environment(),
                ],
            ];
        }

        return $recipients;
    }

    /**
     * Sanitiza o total de destinatários solicitado.
     */
    private function sanitizeCount(int $count): int
    {
        if ($count <= 0) {
            return self::DEFAULT_COUNT;
        }

        return $count;
    }

    /**
     * Garante remetente com domínio seguro de teste.
     */
    private function isSafeSenderAddress(string $email): bool
    {
        $email = mb_strtolower(trim($email));

        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return false;
        }

        $domain = substr((string) strrchr($email, '@'), 1);

        return $domain !== false
            && (
                str_ends_with($domain, '.test')
                || str_ends_with($domain, '.invalid')
            );
    }

    /**
     * Resolve um remetente seguro para a simulação.
     */
    private function resolveSenderAddress(): string
    {
        $configured = trim((string) config('mail.from.address', self::SAFE_SENDER_FALLBACK));

        if ($this->isSafeSenderAddress($configured)) {
            return $configured;
        }

        return self::SAFE_SENDER_FALLBACK;
    }

    /**
     * Normaliza o assunto da campanha simulada.
     */
    private function sanitizeSubject(string $subject): string
    {
        $subject = trim($subject);

        if ($subject === '') {
            return 'Teste de campanha';
        }

        return mb_substr($subject, 0, 255);
    }
}
