<?php

namespace Database\Factories\Crm;

use App\Models\Crm\Bandeira;
use App\Models\Crm\Cidade;
use App\Models\Crm\Classificacao;
use App\Models\Crm\Estado;
use App\Models\Crm\GrupoEmpresarial;
use App\Models\Crm\Rede;
use App\Models\Crm\Regiao;
use App\Models\Crm\Tms;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class PessoaFactory extends Factory
{
    public function configure(): static
    {
        return $this->afterCreating(function ($pessoa) {
            // Sempre criar um endereço principal
            $cidade = Cidade::query()->inRandomOrder()->first();
            if ($cidade) {
                $pessoa->enderecos()->create([
                    'uuid' => (string) Str::uuid(),
                    'tipo' => 'Principal',
                    'cep' => $this->faker->numerify('#####-###'),
                    'estado_id' => $cidade->estado_id,
                    'cidade_id' => $cidade->id,
                    'logradouro' => $this->faker->streetName(),
                    'numero' => $this->faker->buildingNumber(),
                    'bairro' => $this->faker->word(),
                    'principal' => true,
                ]);
            }

            // Sempre criar um telefone
            $pessoa->telefones()->create([
                'uuid' => (string) Str::uuid(),
                'tipo' => 'Celular',
                'telefone' => $this->faker->phoneNumber(),
                'principal' => true,
            ]);

            // Sempre criar um email
            $pessoa->emails()->create([
                'uuid' => (string) Str::uuid(),
                'tipo' => 'Principal',
                'email' => $this->faker->unique()->safeEmail(),
                'principal' => true,
            ]);
        });
    }

    public function definition(): array
    {
        $pfPj = $this->faker->randomElement(['PF', 'PJ']);
        $internacional = $this->faker->boolean(10);

        return [
            'uuid' => (string) Str::uuid(),

            'internacional' => $internacional,

            'ruc' => $internacional
                ? $this->faker->numerify('##########-#')
                : null,

            'cpf_cnpj' => !$internacional
                ? ($pfPj === 'PF'
                    ? $this->faker->numerify('###########')
                    : $this->faker->numerify('##############'))
                : null,

            'pf_pj' => $pfPj,

            'nome' => $pfPj === 'PF'
                ? $this->faker->name()
                : $this->faker->company(),

            // Flags (default = false, states ligam)
            'cliente' => false,
            'fornecedor' => false,
            'frota' => false,
            'motorista' => false,
            'transportadora' => false,
            'posto' => false,
            'prospect' => false,
            'socio' => false,

            // Relacionamentos
            'grupo_empresarial_id' => GrupoEmpresarial::query()->inRandomOrder()->value('id'),
            'classificacao_id' => Classificacao::query()->inRandomOrder()->value('id'),
            'regiao_id' => Regiao::query()->inRandomOrder()->value('id'),

            'ativo' => true,
        ];
    }

    /**
     * Pessoa Física
     */
    public function pessoaFisica(): static
    {
        return $this->state(fn () => [
            'pf_pj' => 'PF',
            'cpf_cnpj' => $this->faker->numerify('###########'),
            'nome' => $this->faker->name(),
            'internacional' => false,
            'ruc' => null,
        ])->afterCreating(function ($pessoa) {
            $pessoa->fisica()->create([
                'uuid' => (string) Str::uuid(),
                'rg' => $this->faker->numerify('#########'),
                'orgao_emissor' => $this->faker->randomElement(['SSP', 'DETRAN', 'PM', 'PC']),
                'data_emissao' => $this->faker->dateTimeBetween('-20 years', '-1 year'),
                'data_nascimento' => $this->faker->dateTimeBetween('-70 years', '-18 years'),
            ]);
        });
    }

    /**
     * Pessoa Jurídica
     */
    public function pessoaJuridica(): static
    {
        return $this->state(fn () => [
            'pf_pj' => 'PJ',
            'cpf_cnpj' => $this->faker->numerify('##############'),
            'nome' => $this->faker->company(),
            'internacional' => false,
            'ruc' => null,
        ])->afterCreating(function ($pessoa) {
            $pessoa->juridica()->create([
                'uuid' => (string) Str::uuid(),
                'nome_fantasia' => $this->faker->company(),
                'ie' => $this->faker->numerify('############'),
                'im' => $this->faker->numerify('########'),
                'enquadramento_fiscal' => $this->faker->randomElement(['Simples Nacional', 'Lucro Presumido', 'Lucro Real', 'MEI']),
                'data_fundacao' => $this->faker->dateTimeBetween('-30 years', '-1 year'),
            ]);
        });
    }

    /**
     * Cliente
     */
    public function cliente(): static
    {
        return $this->state(fn () => [
            'cliente' => true,
        ]);
    }

    /**
     * Fornecedor
     */
    public function fornecedor(): static
    {
        return $this->state(fn () => [
            'fornecedor' => true,
        ]);
    }

    /**
     * Motorista (sempre PF)
     */
    public function motorista(): static
    {
        return $this->state(fn () => [
            'motorista' => true,
            'pf_pj' => 'PF',
            'transportadora' => false,
            'posto' => false,
        ])->afterCreating(function ($pessoa) {
            if (!$pessoa->fisica) {
                $pessoa->fisica()->create([
                    'uuid' => (string) Str::uuid(),
                    'rg' => $this->faker->numerify('#########'),
                    'orgao_emissor' => $this->faker->randomElement(['SSP', 'DETRAN', 'PM', 'PC']),
                    'data_emissao' => $this->faker->dateTimeBetween('-20 years', '-1 year'),
                    'data_nascimento' => $this->faker->dateTimeBetween('-60 years', '-21 years'),
                ]);
            }
            $pessoa->motorista()->create([
                'uuid' => (string) Str::uuid(),
                'cnh' => $this->faker->numerify('###########'),
                'cnh_validade' => $this->faker->dateTimeBetween('now', '+5 years'),
                'toxicologico_validade' => $this->faker->dateTimeBetween('now', '+2 years'),
            ]);
        });
    }

    /**
     * Transportadora (sempre PJ)
     */
    public function transportadora(): static
    {
        return $this->state(fn () => [
            'transportadora' => true,
            'pf_pj' => 'PJ',
            'motorista' => false,
        ])->afterCreating(function ($pessoa) {
            if (!$pessoa->juridica) {
                $pessoa->juridica()->create([
                    'uuid' => (string) Str::uuid(),
                    'nome_fantasia' => $this->faker->company(),
                    'ie' => $this->faker->numerify('############'),
                    'im' => $this->faker->numerify('########'),
                    'enquadramento_fiscal' => $this->faker->randomElement(['Simples Nacional', 'Lucro Presumido', 'Lucro Real']),
                    'data_fundacao' => $this->faker->dateTimeBetween('-30 years', '-1 year'),
                ]);
            }
            $pessoa->transportadora()->create([
                'uuid' => (string) Str::uuid(),
                'tms_id' => Tms::query()->inRandomOrder()->value('id'),
                'rntrc' => $this->faker->numerify('########'),
                'separar_fatura' => $this->faker->boolean(),
                'enviar_protocolo' => $this->faker->boolean(),
            ]);
        });
    }

    /**
     * Posto (sempre PJ)
     */
    public function posto(): static
    {
        return $this->state(fn () => [
            'posto' => true,
            'pf_pj' => 'PJ',
            'motorista' => false,
        ])->afterCreating(function ($pessoa) {
            if (!$pessoa->juridica) {
                $pessoa->juridica()->create([
                    'uuid' => (string) Str::uuid(),
                    'nome_fantasia' => $this->faker->company() . ' Posto',
                    'ie' => $this->faker->numerify('############'),
                    'im' => $this->faker->numerify('########'),
                    'enquadramento_fiscal' => $this->faker->randomElement(['Simples Nacional', 'Lucro Presumido', 'Lucro Real']),
                    'data_fundacao' => $this->faker->dateTimeBetween('-30 years', '-1 year'),
                ]);
            }
            $pessoa->posto()->create([
                'uuid' => (string) Str::uuid(),
                'rede_id' => Rede::query()->inRandomOrder()->value('id'),
                'bandeira_id' => Bandeira::query()->inRandomOrder()->value('id'),
            ]);
        });
    }

    /**
     * Pessoa Internacional
     */
    public function internacional(): static
    {
        return $this->state(fn () => [
            'internacional' => true,
            'pf_pj' => 'PJ',
            'ruc' => $this->faker->numerify('##########-#'),
            'cpf_cnpj' => null,

            // Flags incompatíveis desligadas
            'cliente' => false,
            'motorista' => false,
            'transportadora' => false,
            'posto' => false,
        ]);
    }
}
