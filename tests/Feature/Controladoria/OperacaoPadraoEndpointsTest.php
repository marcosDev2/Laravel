<?php

namespace Tests\Feature\Controladoria;

use App\Actions\Controladoria\OperacaoPadrao\ListOperacaoPadraoAction;
use Illuminate\Pagination\LengthAwarePaginator;
use Mockery;
use Tests\TestCase;

class OperacaoPadraoEndpointsTest extends TestCase
{
    public function test_index_returns_422_when_uuid_pessoa_is_missing(): void
    {
        $response = $this->getJson('/api/controladoria/operacoes-padrao?page=1&per_page=30&search=');

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['uuid_pessoa']);
    }

    public function test_index_returns_200_when_uuid_pessoa_is_valid(): void
    {
        $pessoaUuid = '4f87d958-2a02-4bdf-bf05-5cbbded093a9';

        $paginator = new LengthAwarePaginator(
            [],
            0,
            30,
            1,
            ['path' => '/api/controladoria/operacoes-padrao']
        );

        $mock = Mockery::mock(ListOperacaoPadraoAction::class);
        $mock->shouldReceive('execute')
            ->once()
            ->with([
                'per_page' => 30,
                'uuid_pessoa' => $pessoaUuid,
                'search' => '',
            ])
            ->andReturn($paginator);
        $this->app->instance(ListOperacaoPadraoAction::class, $mock);

        $response = $this->getJson(
            "/api/controladoria/operacoes-padrao?page=1&per_page=30&search=&uuid_pessoa={$pessoaUuid}"
        );

        $response->assertStatus(200)
            ->assertJsonPath('meta.per_page', 30);
    }
}
