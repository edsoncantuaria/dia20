<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_404_page_is_customized_in_portuguese(): void
    {
        $response = $this->get('/pagina-que-nao-existe');
        $response->assertNotFound();
        $response->assertSee('Página não encontrada');
    }

    public function test_403_is_returned_for_forbidden_business_access(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $owner->id, 'opened_at' => '2024-01-01']);

        $response = $this->actingAs($other)->get(route('export.ics', ['business' => $business, 'year' => 2026]));

        $response->assertForbidden();
    }

    public function test_error_views_exist(): void
    {
        foreach ([403, 404, 419, 429, 500, 503] as $code) {
            $this->assertFileExists(resource_path("views/errors/{$code}.blade.php"));
        }
    }
}
