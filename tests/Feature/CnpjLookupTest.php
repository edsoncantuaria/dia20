<?php

namespace Tests\Feature;

use App\Models\User;
use App\Rules\CpfOrCnpj;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class CnpjLookupTest extends TestCase
{
    use RefreshDatabase;

    private const CNPJ = '11222333000181';

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_requires_authentication(): void
    {
        $this->getJson('/consulta/cnpj/'.self::CNPJ)->assertUnauthorized();
    }

    public function test_returns_company_and_caches_result(): void
    {
        Http::fake(['*' => Http::response([
            'razao_social' => 'PADARIA DO CEDRO LTDA',
            'nome_fantasia' => 'Padaria do Cedro',
            'descricao_situacao_cadastral' => 'ATIVA',
            'municipio' => 'NITEROI',
            'uf' => 'RJ',
            'descricao_tipo_de_logradouro' => 'RUA',
            'logradouro' => 'DAS FLORES',
        ])]);
        $user = User::factory()->create();

        $first = $this->actingAs($user)->getJson('/consulta/cnpj/11222333000181');
        $first->assertOk()->assertJson([
            'razao_social' => 'PADARIA DO CEDRO LTDA',
            'situacao' => 'ATIVA',
            'logradouro' => 'RUA DAS FLORES',
        ]);

        $this->actingAs($user)->getJson('/consulta/cnpj/'.self::CNPJ)->assertOk();

        Http::assertSentCount(1);
    }

    public function test_rejects_invalid_cnpj_without_calling_api(): void
    {
        Http::fake();

        $this->actingAs(User::factory()->create())->getJson('/consulta/cnpj/11222333000182')->assertStatus(422);

        Http::assertNothingSent();
    }

    public function test_unknown_cnpj_returns_404(): void
    {
        Http::fake(['*' => Http::response(['message' => 'CNPJ não encontrado'], 404)]);

        $this->actingAs(User::factory()->create())->getJson('/consulta/cnpj/'.self::CNPJ)->assertNotFound();
    }

    public function test_provider_failure_returns_503_with_manual_fallback_message(): void
    {
        Http::fake(['*' => Http::response('erro', 500)]);

        $this->actingAs(User::factory()->create())->getJson('/consulta/cnpj/'.self::CNPJ)
            ->assertStatus(503)
            ->assertJsonFragment(['message' => 'A consulta de CNPJ está indisponível no momento. Preencha os dados manualmente.']);
    }

    public function test_cpf_or_cnpj_rule_messages(): void
    {
        $rule = fn (string $v) => Validator::make(['d' => $v], ['d' => [new CpfOrCnpj]]);

        $this->assertTrue($rule('11.222.333/0001-81')->passes());
        $this->assertSame('O CNPJ informado é inválido.', $rule('11.222.333/0001-82')->errors()->first('d'));
        $this->assertSame('Informe um CPF (11 dígitos) ou um CNPJ (14 dígitos).', $rule('123')->errors()->first('d'));
        $this->assertTrue($rule('529.982.247-25')->passes());
    }
}
