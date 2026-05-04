<?php

namespace Tests\Unit\Services\Lancamento\Ciot;

use App\Services\Lancamento\Ciot\Support\CiotCancellationDeadlineValidator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class CiotCancellationDeadlineValidatorTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Config::set('app.timezone', 'America/Cuiaba');
    }

    public function test_validate_allows_tipo_um_within_twenty_percent_window(): void
    {
        $validator = app(CiotCancellationDeadlineValidator::class);

        $validator->validate(
            1,
            '2026-04-05',
            '2026-04-05',
            null,
            Carbon::parse('2026-04-05 04:00:00', 'America/Cuiaba'),
        );

        $this->assertTrue(true);
    }

    public function test_validate_rejects_tipo_um_after_twenty_percent_window(): void
    {
        $validator = app(CiotCancellationDeadlineValidator::class);

        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('Prazo de cancelamento do CIOT expirado.');

        $validator->validate(
            1,
            '2026-04-05',
            '2026-04-05',
            null,
            Carbon::parse('2026-04-05 05:00:00', 'America/Cuiaba'),
        );
    }

    public function test_validate_rejects_tipo_um_when_dates_are_missing(): void
    {
        $validator = app(CiotCancellationDeadlineValidator::class);

        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('Nao foi possivel validar o prazo de cancelamento do CIOT.');

        $validator->validate(
            1,
            null,
            '2026-04-05',
            null,
            Carbon::parse('2026-04-05 04:00:00', 'America/Cuiaba'),
        );
    }

    public function test_validate_allows_tipo_tres_within_five_day_window(): void
    {
        $validator = app(CiotCancellationDeadlineValidator::class);

        $validator->validate(
            3,
            null,
            null,
            Carbon::parse('2026-04-01 02:00:00', 'America/Cuiaba'),
            Carbon::parse('2026-04-05 01:59:59', 'America/Cuiaba'),
        );

        $this->assertTrue(true);
    }

    public function test_validate_rejects_tipo_tres_after_five_day_window(): void
    {
        $validator = app(CiotCancellationDeadlineValidator::class);

        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('Prazo de cancelamento do CIOT expirado.');

        $validator->validate(
            3,
            null,
            null,
            Carbon::parse('2026-04-01 02:00:00', 'America/Cuiaba'),
            Carbon::parse('2026-04-06 02:00:01', 'America/Cuiaba'),
        );
    }
}
