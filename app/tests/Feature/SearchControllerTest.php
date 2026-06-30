<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchControllerTest extends TestCase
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
        $this->get('/buscar')->assertRedirect('/iniciar-sesion');
    }

    public function test_index_shows_empty_state_without_query(): void
    {
        $this->actingAs($this->admin)
            ->get('/buscar')
            ->assertOk()
            ->assertSee('Escribe al menos un termino');
    }

    public function test_index_finds_clients_by_name_or_phone(): void
    {
        Client::factory()->create(['name' => 'Bar Central', 'phone' => '+34000111111', 'is_active' => true]);
        Client::factory()->create(['name' => 'Otro cliente', 'phone' => '+34000222222', 'is_active' => true]);

        $this->actingAs($this->admin)
            ->get('/buscar?q=Central')
            ->assertOk()
            ->assertSee('Bar Central')
            ->assertDontSee('Otro cliente');

        $this->actingAs($this->admin)
            ->get('/buscar?q=22222')
            ->assertOk()
            ->assertSee('Otro cliente');
    }

    public function test_index_finds_orders_by_ai_summary(): void
    {
        $client = Client::factory()->create();
        Order::factory()->for($client)->create(['ai_summary' => 'Cliente quiere 8 cajas']);
        Order::factory()->for($client)->create(['ai_summary' => 'Cliente cancela']);

        $this->actingAs($this->admin)
            ->get('/buscar?q=8+cajas')
            ->assertOk()
            ->assertSee('8 cajas');
        $this->assertDatabaseCount('orders', 2);
    }
}
