<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    public function test_index_requires_auth(): void
    {
        $this->get('/clientes')->assertRedirect('/iniciar-sesion');
    }

    public function test_index_displays_clients(): void
    {
        $clients = Client::factory(3)->create();

        $response = $this->actingAs($this->admin)->get('/clientes');

        $response->assertOk();
        foreach ($clients as $client) {
            $response->assertSee($client->name);
        }
    }

    public function test_index_filters_by_search(): void
    {
        Client::factory()->create(['name' => 'Juan Perez']);
        Client::factory()->create(['name' => 'Maria Lopez']);

        $response = $this->actingAs($this->admin)->get('/clientes?search=Juan');

        $response->assertOk();
        $response->assertSee('Juan Perez');
        $response->assertDontSee('Maria Lopez');
    }

    public function test_index_filters_by_visit_day(): void
    {
        Client::factory()->create(['name' => 'Lunes Client', 'visit_day' => 'monday']);
        Client::factory()->create(['name' => 'Martes Client', 'visit_day' => 'tuesday']);

        $response = $this->actingAs($this->admin)->get('/clientes?visit_day=monday');

        $response->assertOk()->assertSee('Lunes Client')->assertDontSee('Martes Client');
    }

    public function test_index_filters_by_consent_status(): void
    {
        Client::factory()->create(['name' => 'Approved', 'consent_status' => 'approved']);
        Client::factory()->create(['name' => 'Pending', 'consent_status' => 'pending']);

        $response = $this->actingAs($this->admin)->get('/clientes?consent_status=approved');

        $response->assertOk()->assertSee('Approved')->assertDontSee('Pending');
    }

    public function test_index_filters_by_is_active(): void
    {
        Client::factory()->create(['name' => 'Active One', 'is_active' => true]);
        Client::factory()->create(['name' => 'Inactive One', 'is_active' => false]);

        $response = $this->actingAs($this->admin)->get('/clientes?is_active=1');

        $response->assertOk()->assertSee('Active One')->assertDontSee('Inactive One');
    }

    public function test_create_requires_auth(): void
    {
        $this->get('/clientes/crear')->assertRedirect('/iniciar-sesion');
    }

    public function test_create_displays_form(): void
    {
        $this->actingAs($this->admin)->get('/clientes/crear')->assertOk();
    }

    public function test_store_creates_client(): void
    {
        $data = [
            'name' => 'Nuevo Cliente',
            'phone' => '+521234567890',
            'visit_day' => 'monday',
            'usual_order' => '2kg de tortillas',
            'notes' => 'Entregar antes de las 10',
            'consent_status' => 'approved',
        ];

        $response = $this->actingAs($this->admin)->post('/clientes', $data);

        $response->assertRedirect(route('clients.show', Client::first()));
        $this->assertDatabaseHas('clients', ['phone' => '+521234567890']);
    }

    public function test_store_validates_required_fields(): void
    {
        $response = $this->actingAs($this->admin)->post('/clientes', []);

        $response->assertSessionHasErrors(['name', 'phone', 'visit_day', 'consent_status']);
    }

    public function test_store_validates_phone_format(): void
    {
        $response = $this->actingAs($this->admin)->post('/clientes', [
            'name' => 'Test',
            'phone' => 'invalid',
            'visit_day' => 'monday',
            'consent_status' => 'pending',
        ]);

        $response->assertSessionHasErrors('phone');
    }

    public function test_store_validates_unique_phone(): void
    {
        Client::factory()->create(['phone' => '+521234567890']);

        $response = $this->actingAs($this->admin)->post('/clientes', [
            'name' => 'Test',
            'phone' => '+521234567890',
            'visit_day' => 'monday',
            'consent_status' => 'pending',
        ]);

        $response->assertSessionHasErrors('phone');
    }

    public function test_store_validates_visit_day(): void
    {
        $response = $this->actingAs($this->admin)->post('/clientes', [
            'name' => 'Test',
            'phone' => '+521234567890',
            'visit_day' => 'invalid-day',
            'consent_status' => 'pending',
        ]);

        $response->assertSessionHasErrors('visit_day');
    }

    public function test_store_validates_consent_status(): void
    {
        $response = $this->actingAs($this->admin)->post('/clientes', [
            'name' => 'Test',
            'phone' => '+521234567890',
            'visit_day' => 'monday',
            'consent_status' => 'invalid',
        ]);

        $response->assertSessionHasErrors('consent_status');
    }

    public function test_store_defaults_is_active_to_true(): void
    {
        $this->actingAs($this->admin)->post('/clientes', [
            'name' => 'Test',
            'phone' => '+521234567890',
            'visit_day' => 'monday',
            'consent_status' => 'pending',
        ]);

        $this->assertDatabaseHas('clients', ['phone' => '+521234567890', 'is_active' => true]);
    }

    public function test_show_displays_client_detail(): void
    {
        $client = Client::factory()->create();

        $response = $this->actingAs($this->admin)->get("/clientes/{$client->id}");

        $response->assertOk()->assertSee($client->name);
    }

    public function test_edit_displays_form(): void
    {
        $client = Client::factory()->create();

        $this->actingAs($this->admin)->get("/clientes/{$client->id}/editar")->assertOk();
    }

    public function test_update_modifies_client(): void
    {
        $client = Client::factory()->create(['name' => 'Original']);

        $this->actingAs($this->admin)->patch("/clientes/{$client->id}", [
            'name' => 'Updated',
            'phone' => $client->phone,
            'visit_day' => $client->visit_day,
            'consent_status' => $client->consent_status,
        ]);

        $this->assertDatabaseHas('clients', ['id' => $client->id, 'name' => 'Updated']);
    }

    public function test_update_validates_unique_phone_except_self(): void
    {
        $client = Client::factory()->create(['phone' => '+521111111111']);

        $response = $this->actingAs($this->admin)->patch("/clientes/{$client->id}", [
            'name' => $client->name,
            'phone' => $client->phone,
            'visit_day' => $client->visit_day,
            'consent_status' => $client->consent_status,
        ]);

        $response->assertSessionHasNoErrors();
    }

    public function test_destroy_deletes_client(): void
    {
        $client = Client::factory()->create();

        $this->actingAs($this->admin)->delete("/clientes/{$client->id}");

        $this->assertModelMissing($client);
    }

    public function test_toggle_active_changes_status(): void
    {
        $client = Client::factory()->create(['is_active' => true]);

        $this->actingAs($this->admin)->patch("/clientes/{$client->id}/alternar-activo");

        $this->assertDatabaseHas('clients', ['id' => $client->id, 'is_active' => false]);
    }

    public function test_toggle_active_activates_inactive_client(): void
    {
        $client = Client::factory()->create(['is_active' => false]);

        $this->actingAs($this->admin)->patch("/clientes/{$client->id}/alternar-activo");

        $this->assertDatabaseHas('clients', ['id' => $client->id, 'is_active' => true]);
    }

    public function test_store_persists_provider_chat_id(): void
    {
        $response = $this->actingAs($this->admin)->post('/clientes', [
            'name' => 'Cliente Telegram',
            'phone' => '+34611223344',
            'provider_chat_id' => '555111222',
            'visit_day' => 'monday',
            'consent_status' => 'approved',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('clients', [
            'name' => 'Cliente Telegram',
            'provider_chat_id' => '555111222',
        ]);
    }

    public function test_update_persists_provider_chat_id(): void
    {
        $client = Client::factory()->create(['provider_chat_id' => null]);

        $this->actingAs($this->admin)->patch("/clientes/{$client->id}", [
            'name' => $client->name,
            'phone' => $client->phone,
            'provider_chat_id' => '777888999',
            'visit_day' => $client->visit_day,
            'consent_status' => $client->consent_status,
        ]);

        $this->assertDatabaseHas('clients', [
            'id' => $client->id,
            'provider_chat_id' => '777888999',
        ]);
    }
}
