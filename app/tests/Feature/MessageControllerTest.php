<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MessageControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    }

    public function test_index_requires_auth(): void
    {
        $this->get('/mensajes')->assertRedirect('/iniciar-sesion');
    }

    public function test_index_lists_all_messages_by_default(): void
    {
        $client = Client::factory()->create();
        Message::factory()->for($client)->create(['body' => 'Mensaje uno']);
        Message::factory()->for($client)->telegram()->create(['body' => 'Mensaje dos']);

        $this->actingAs($this->admin)
            ->get('/mensajes')
            ->assertOk()
            ->assertSee('Mensaje uno')
            ->assertSee('Mensaje dos');
    }

    public function test_index_filters_by_provider(): void
    {
        $client = Client::factory()->create();
        Message::factory()->for($client)->create(['body' => 'WhatsApp visible']);
        Message::factory()->for($client)->telegram()->create(['body' => 'Telegram visible']);

        $this->actingAs($this->admin)
            ->get('/mensajes?provider=whatsapp')
            ->assertOk()
            ->assertSee('WhatsApp visible')
            ->assertDontSee('Telegram visible');
    }

    public function test_index_filters_by_direction(): void
    {
        $client = Client::factory()->create();
        Message::factory()->for($client)->incoming()->create(['body' => 'Recibido visible']);
        Message::factory()->for($client)->outgoing()->create(['body' => 'Enviado visible']);

        $this->actingAs($this->admin)
            ->get('/mensajes?direction=incoming')
            ->assertOk()
            ->assertSee('Recibido visible')
            ->assertDontSee('Enviado visible');
    }

    public function test_index_filters_by_status(): void
    {
        $client = Client::factory()->create();
        Message::factory()->for($client)->create(['body' => 'Sent visible', 'status' => 'sent']);
        Message::factory()->for($client)->failed()->create(['body' => 'Error visible']);

        $this->actingAs($this->admin)
            ->get('/mensajes?status=error')
            ->assertOk()
            ->assertSee('Error visible')
            ->assertDontSee('Sent visible');
    }

    public function test_index_filters_by_search(): void
    {
        $client = Client::factory()->create();
        Message::factory()->for($client)->create(['body' => 'Quiero seis cajas']);
        Message::factory()->for($client)->create(['body' => 'Confirmo pedido']);

        $this->actingAs($this->admin)
            ->get('/mensajes?search=cajas')
            ->assertOk()
            ->assertSee('Quiero seis cajas')
            ->assertDontSee('Confirmo pedido');
    }

    public function test_index_filters_by_client_id(): void
    {
        $clientA = Client::factory()->create(['name' => 'Cliente A']);
        $clientB = Client::factory()->create(['name' => 'Cliente B']);
        Message::factory()->for($clientA)->create(['body' => 'Mensaje de A']);
        Message::factory()->for($clientB)->create(['body' => 'Mensaje de B']);

        $this->actingAs($this->admin)
            ->get("/mensajes?client_id={$clientA->id}")
            ->assertOk()
            ->assertSee('Mensaje de A')
            ->assertDontSee('Mensaje de B');
    }

    public function test_index_filters_by_date_range(): void
    {
        $client = Client::factory()->create();
        Message::factory()->for($client)->create(['body' => 'Reciente', 'sent_at' => now(), 'created_at' => now()]);
        Message::factory()->for($client)->create(['body' => 'Antiguo', 'sent_at' => now()->subDays(10), 'created_at' => now()->subDays(10)]);

        $this->actingAs($this->admin)
            ->get('/mensajes?date_from='.now()->subDays(2)->format('Y-m-d'))
            ->assertOk()
            ->assertSee('Reciente')
            ->assertDontSee('Antiguo');
    }

    public function test_index_rejects_invalid_status(): void
    {
        $this->actingAs($this->admin)
            ->get('/mensajes?status=not-a-real-status')
            ->assertSessionHasErrors('status');
    }
}
