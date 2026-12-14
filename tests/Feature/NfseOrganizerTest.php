<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\NfseDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class NfseOrganizerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Business $business;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->business = Business::factory()->create(['user_id' => $this->user->id]);
    }

    private function upload(string $fixture, ?string $name = null)
    {
        $path = base_path('fixtures/nfse/'.$fixture);

        return $this->actingAs($this->user)->post(
            route('invoices.documents.store', $this->business),
            ['xml' => new UploadedFile($path, $name ?? $fixture, 'application/xml', null, true)],
        );
    }

    public function test_upload_valid_xml_organizes_and_feeds_revenue(): void
    {
        $response = $this->upload('nacional-valida.xml');

        $document = NfseDocument::sole();
        $response->assertRedirect(route('invoices.documents.show', [$this->business, $document]));
        $this->assertSame(NfseDocument::STATUS_ORGANIZADA, $document->status);
        $this->assertSame('42', $document->number);
        $this->assertSame(150000, $document->amount_cents);
        $this->assertSame(3000, $document->iss_cents);
        $this->assertNotNull($document->revenue_id);
        $this->assertTrue($document->revenue_created);
        $this->assertDatabaseHas('revenues', [
            'business_id' => $this->business->id,
            'amount_cents' => 150000,
            'invoice_number' => '42',
            'customer_document' => '11222333000181',
        ]);
    }

    public function test_upload_same_xml_twice_does_not_duplicate(): void
    {
        $this->upload('abrasf-valida.xml');
        $this->upload('abrasf-valida.xml')->assertSessionHas('status', 'Este XML já estava organizado.');

        $this->assertSame(1, NfseDocument::count());
        $this->assertSame(1, $this->business->revenues()->count());
    }

    public function test_invalid_xml_goes_to_review_without_revenue(): void
    {
        $this->upload('invalida.xml');

        $document = NfseDocument::sole();
        $this->assertSame(NfseDocument::STATUS_REVISAR, $document->status);
        $this->assertNotNull($document->parse_error);
        $this->assertNull($document->revenue_id);
        $this->assertSame(0, $this->business->revenues()->count());
    }

    public function test_completing_review_document_organizes_and_feeds_revenue(): void
    {
        $this->upload('invalida.xml');
        $document = NfseDocument::sole();

        $this->actingAs($this->user)->put(
            route('invoices.documents.complete', [$this->business, $document]),
            [
                'number' => '999',
                'competence_on' => '2026-06-01',
                'taker_name' => 'Padaria do Cedro LTDA',
                'taker_document' => '11.222.333/0001-81',
                'service_description' => 'Confecção de uniformes',
                'amount' => '1.500,00',
                'iss' => '30,00',
            ],
        )->assertRedirect(route('invoices.documents.show', [$this->business, $document]));

        $document->refresh();
        $this->assertSame(NfseDocument::STATUS_ORGANIZADA, $document->status);
        $this->assertNull($document->parse_error);
        $this->assertSame(150000, $document->amount_cents);
        $this->assertSame(3000, $document->iss_cents);
        $this->assertSame(147000, $document->net_cents);
        $this->assertDatabaseHas('revenues', ['invoice_number' => '999', 'amount_cents' => 150000]);
    }

    public function test_list_search_filter_and_totals(): void
    {
        $this->upload('nacional-valida.xml');
        $this->upload('abrasf-valida.xml');
        $this->upload('invalida.xml');

        $this->actingAs($this->user)
            ->get(route('invoices.index', [$this->business, 'ano' => 2026, 'mes' => 6]))
            ->assertOk()
            ->assertSee('Padaria do Cedro LTDA')
            ->assertSee('Clínica Exemplo Saúde LTDA')
            ->assertSee('1 em revisar')
            ->assertSee('R$ 4.300,00')
            ->assertSee('ISS somado: R$ 86,00');

        $this->actingAs($this->user)
            ->get(route('invoices.index', [$this->business, 'q' => 'Cedro']))
            ->assertOk()
            ->assertSee('Padaria do Cedro LTDA')
            ->assertDontSee('Clínica Exemplo Saúde LTDA');

        $this->actingAs($this->user)
            ->get(route('invoices.index', [$this->business, 'situacao' => 'revisar']))
            ->assertOk()
            ->assertSee('invalida.xml')
            ->assertDontSee('Padaria do Cedro LTDA');
    }

    public function test_detail_download_and_delete(): void
    {
        $this->upload('nacional-valida.xml');
        $document = NfseDocument::sole();

        $this->actingAs($this->user)
            ->get(route('invoices.documents.show', [$this->business, $document]))
            ->assertOk()
            ->assertSee('11.222.333/0001-81')
            ->assertSee('R$ 30,00');

        $this->actingAs($this->user)
            ->get(route('invoices.documents.xml', [$this->business, $document]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('nNFSe', false);

        $this->actingAs($this->user)
            ->delete(route('invoices.documents.destroy', [$this->business, $document]))
            ->assertRedirect(route('invoices.index', $this->business));

        $this->assertSame(0, NfseDocument::count());
        $this->assertSame(0, $this->business->revenues()->count());
    }

    public function test_other_user_cannot_access_document(): void
    {
        $this->upload('nacional-valida.xml');
        $document = NfseDocument::sole();
        $other = User::factory()->create();
        $otherBusiness = Business::factory()->create(['user_id' => $other->id]);

        $this->actingAs($other)
            ->get(route('invoices.documents.show', [$this->business, $document]))
            ->assertForbidden();

        $this->actingAs($other)
            ->get(route('invoices.documents.show', [$otherBusiness, $document]))
            ->assertNotFound();
    }

    public function test_upload_requires_file(): void
    {
        $this->actingAs($this->user)
            ->post(route('invoices.documents.store', $this->business), [])
            ->assertSessionHasErrors('xml');
    }
}
