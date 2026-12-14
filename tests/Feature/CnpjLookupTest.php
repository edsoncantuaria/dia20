<?php

namespace Tests\Feature;

use App\Models\Business;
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
            'cnae_fiscal' => 1091102,
            'cnae_fiscal_descricao' => 'Fabricação de produtos de padaria e confeitaria',
            'cnaes_secundarios' => [
                ['codigo' => 4721102, 'descricao' => 'Padaria e confeitaria com predominância de revenda'],
            ],
            'data_inicio_atividade' => '2015-03-02',
            'natureza_juridica' => 'Sociedade Empresária Limitada',
            'porte' => 'MICRO EMPRESA',
            'opcao_pelo_mei' => false,
            'opcao_pelo_simples' => true,
        ])]);
        $user = User::factory()->create();

        $first = $this->actingAs($user)->getJson('/consulta/cnpj/11222333000181');
        $first->assertOk()->assertJson([
            'razao_social' => 'PADARIA DO CEDRO LTDA',
            'situacao' => 'ATIVA',
            'logradouro' => 'RUA DAS FLORES',
            'cnae_codigo' => '1091102',
            'cnae_descricao' => 'Fabricação de produtos de padaria e confeitaria',
            'cnaes_secundarios' => [
                ['codigo' => '4721102', 'descricao' => 'Padaria e confeitaria com predominância de revenda'],
            ],
            'abertura' => '2015-03-02',
            'mei' => false,
            'simples' => true,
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

    public function test_consultation_page_queries_arbitrary_cnpj_and_keeps_session_history(): void
    {
        Http::fake(['*' => Http::response([
            'razao_social' => 'PADARIA DO CEDRO LTDA',
            'nome_fantasia' => 'Padaria do Cedro',
            'descricao_situacao_cadastral' => 'ATIVA',
            'municipio' => 'NITEROI',
            'uf' => 'RJ',
            'cnae_fiscal' => 1091102,
            'cnae_fiscal_descricao' => 'Fabricação de produtos de padaria e confeitaria',
            'cnaes_secundarios' => [],
            'data_inicio_atividade' => '2015-03-02',
            'opcao_pelo_mei' => false,
            'opcao_pelo_simples' => true,
        ])]);
        $user = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->get(route('cnpj.consultation', $business))
            ->assertOk()
            ->assertSee('Nenhuma consulta nesta sessão ainda.');

        $this->actingAs($user)
            ->post(route('cnpj.consultation.store', $business), ['cnpj' => '11.222.333/0001-81'])
            ->assertRedirect(route('cnpj.consultation', $business));

        $this->actingAs($user)
            ->get(route('cnpj.consultation', $business))
            ->assertOk()
            ->assertSee('PADARIA DO CEDRO LTDA')
            ->assertSee('1091102 — Fabricação de produtos de padaria e confeitaria')
            ->assertSee('Histórico da sessão')
            ->assertSee('11.222.333/0001-81');

        // Reconsultar o mesmo CNPJ não duplica o histórico.
        $this->actingAs($user)
            ->post(route('cnpj.consultation.store', $business), ['cnpj' => self::CNPJ]);
        $this->assertCount(1, session('cnpj_history'));

        $this->actingAs($user)
            ->delete(route('cnpj.consultation.clear', $business))
            ->assertRedirect(route('cnpj.consultation', $business));
        $this->assertNull(session('cnpj_history'));
    }

    public function test_consultation_page_rejects_invalid_and_reports_unavailable_honestly(): void
    {
        $user = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $user->id]);

        Http::fake();
        $this->actingAs($user)
            ->post(route('cnpj.consultation.store', $business), ['cnpj' => '11.222.333/0001-82'])
            ->assertSessionHasErrors('cnpj');
        Http::assertNothingSent();

        Http::fake(['*' => Http::response('erro', 500)]);
        $this->actingAs($user)
            ->post(route('cnpj.consultation.store', $business), ['cnpj' => self::CNPJ])
            ->assertSessionHasErrors('cnpj');
        $this->assertNull(session('cnpj_result'));
    }
}
