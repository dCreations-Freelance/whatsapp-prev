<?php

namespace Tests\Feature;

use App\Actions\CreateOrderFromAIInterpretationAction;
use App\Models\AIInterpretation;
use App\Models\Client;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderControllerTest extends TestCase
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
        $this->get('/pedidos')->assertRedirect('/iniciar-sesion');
    }

    public function test_index_displays_pending_orders_by_default(): void
    {
        $pending = Order::factory()->create(['original_message' => 'Pedido pendiente visible']);
        Order::factory()->reviewed('approved')->create(['original_message' => 'Pedido aprobado oculto']);

        $response = $this->actingAs($this->admin)->get('/pedidos');

        $response->assertOk();
        $response->assertSee($pending->client->name);
        $response->assertSee('Pedido pendiente visible');
        $response->assertDontSee('Pedido aprobado oculto');
    }

    public function test_index_filters_by_status(): void
    {
        Order::factory()->create(['original_message' => 'Mensaje pendiente oculto']);
        Order::factory()->reviewed('approved')->create(['original_message' => 'Mensaje aprobado visible']);

        $response = $this->actingAs($this->admin)->get('/pedidos?status=approved');

        $response->assertOk();
        $response->assertSee('Mensaje aprobado visible');
        $response->assertDontSee('Mensaje pendiente oculto');
    }

    public function test_index_filters_by_search(): void
    {
        $client = Client::factory()->create(['name' => 'Bar Central']);
        Order::factory()->for($client)->create(['original_message' => 'Necesito agua']);
        Order::factory()->create(['original_message' => 'Otro pedido']);

        $response = $this->actingAs($this->admin)->get('/pedidos?status=all&search=Central');

        $response->assertOk();
        $response->assertSee('Bar Central');
        $response->assertDontSee('Otro pedido');
    }

    public function test_show_requires_auth(): void
    {
        $order = Order::factory()->create();

        $this->get("/pedidos/{$order->id}")->assertRedirect('/iniciar-sesion');
    }

    public function test_show_displays_review_context(): void
    {
        $client = Client::factory()->create([
            'name' => 'Cliente Revision',
            'usual_order' => '10 cajas habituales',
        ]);
        $order = Order::factory()->for($client)->create([
            'original_message' => 'Hoy quiero 12 cajas',
            'ai_summary' => 'Cliente modifica a 12 cajas',
            'interpreted_order' => ['items' => [['name' => 'cajas', 'quantity' => 12]]],
        ]);
        AIInterpretation::factory()->for($order)->for($client)->create(['intent' => 'modify_order']);

        $response = $this->actingAs($this->admin)->get("/pedidos/{$order->id}");

        $response->assertOk();
        $response->assertSee('Cliente Revision');
        $response->assertSee('10 cajas habituales');
        $response->assertSee('Hoy quiero 12 cajas');
        $response->assertSee('Cliente modifica a 12 cajas');
        $response->assertSee('modify_order');
    }

    public function test_user_can_update_final_order_and_notes(): void
    {
        $order = Order::factory()->create();

        $response = $this->actingAs($this->admin)->patch("/pedidos/{$order->id}", [
            'final_order' => 'Pedido final editado',
            'human_notes' => 'Nota interna',
        ]);

        $response->assertRedirect(route('orders.show', $order));
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'pending_review',
            'final_order' => 'Pedido final editado',
            'human_notes' => 'Nota interna',
            'reviewed_by' => null,
            'reviewed_at' => null,
        ]);
    }

    public function test_user_can_approve_order_and_audit_is_recorded(): void
    {
        $order = Order::factory()->create();

        $response = $this->actingAs($this->admin)->patch("/pedidos/{$order->id}/aprobar", [
            'final_order' => 'Pedido aprobado final',
            'human_notes' => 'Revisado por operador',
        ]);

        $response->assertRedirect(route('orders.show', $order));
        $order->refresh();

        $this->assertSame('approved', $order->status);
        $this->assertSame('Pedido aprobado final', $order->final_order);
        $this->assertSame($this->admin->id, $order->reviewed_by);
        $this->assertNotNull($order->reviewed_at);
    }

    public function test_user_can_mark_order_as_doubtful_and_audit_is_recorded(): void
    {
        $order = Order::factory()->create();

        $this->actingAs($this->admin)->patch("/pedidos/{$order->id}/marcar-dudoso", [
            'final_order' => 'Pedido dudoso',
            'human_notes' => 'Falta confirmar cantidad',
        ]);

        $order->refresh();

        $this->assertSame('doubtful', $order->status);
        $this->assertSame($this->admin->id, $order->reviewed_by);
        $this->assertNotNull($order->reviewed_at);
    }

    public function test_user_can_discard_order_and_audit_is_recorded(): void
    {
        $order = Order::factory()->create();

        $this->actingAs($this->admin)->patch("/pedidos/{$order->id}/descartar", [
            'human_notes' => 'Mensaje irrelevante',
        ]);

        $order->refresh();

        $this->assertSame('discarded', $order->status);
        $this->assertSame($this->admin->id, $order->reviewed_by);
        $this->assertNotNull($order->reviewed_at);
    }

    public function test_guest_cannot_review_orders(): void
    {
        $order = Order::factory()->create();

        $this->patch("/pedidos/{$order->id}/aprobar", [
            'final_order' => 'No autorizado',
        ])->assertRedirect('/iniciar-sesion');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'pending_review',
            'reviewed_by' => null,
        ]);
    }

    public function test_ai_created_order_remains_pending_human_review_even_for_cancellation(): void
    {
        $client = Client::factory()->create();

        $order = (new CreateOrderFromAIInterpretationAction)->execute($client, 'Cancela el pedido', [
            'intent' => 'cancel_order',
            'summary' => 'Cliente pide cancelar',
            'interpreted_order' => ['action' => 'cancel'],
            'confidence' => 0.900,
            'needs_human_review' => true,
        ]);

        $this->assertSame('pending_review', $order->status);
        $this->assertNull($order->reviewed_by);
        $this->assertNull($order->reviewed_at);
        $this->assertDatabaseHas('ai_interpretations', [
            'order_id' => $order->id,
            'intent' => 'cancel_order',
            'needs_human_review' => true,
        ]);
    }
}
