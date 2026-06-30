<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Message;
use App\Models\Order;
use App\Models\ReminderLog;
use App\Models\User;
use App\Services\Dashboard\DashboardMetricsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DashboardControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-06-30 10:00:00'));
        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_index_requires_auth(): void
    {
        $this->get('/panel')->assertRedirect('/iniciar-sesion');
    }

    public function test_index_renders_for_authenticated_user(): void
    {
        $this->actingAs($this->admin)
            ->get('/panel')
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Recordatorios enviados hoy');
    }

    public function test_metrics_count_reminders_sent_today(): void
    {
        $client = Client::factory()->create();
        ReminderLog::factory()->for($client)->firstReminder()->sent()->create(['sent_at' => now()]);
        ReminderLog::factory()->for($client)->firstReminder()->sent()->create(['sent_at' => now()]);
        ReminderLog::factory()->for($client)->secondReminder()->sent()->create(['sent_at' => now()]);
        ReminderLog::factory()->for($client)->firstReminder()->sent()->create(['sent_at' => now()->subDay()]);

        $metrics = app(DashboardMetricsService::class)->collect();

        $this->assertSame(3, $metrics['reminders_sent_today']);
    }

    public function test_metrics_count_pending_clients_today(): void
    {
        $today = strtolower(now()->format('l'));
        Client::factory()->create(['visit_day' => $today, 'is_active' => true, 'consent_status' => 'approved']);
        Client::factory()->create(['visit_day' => $today, 'is_active' => true, 'consent_status' => 'pending']);
        Client::factory()->create(['visit_day' => $today, 'is_active' => false, 'consent_status' => 'approved']);
        Client::factory()->create(['visit_day' => 'monday', 'is_active' => true, 'consent_status' => 'approved']);

        $metrics = app(DashboardMetricsService::class)->collect();

        $this->assertSame(1, $metrics['pending_clients_today']);
    }

    public function test_metrics_count_incoming_messages_today(): void
    {
        $client = Client::factory()->create();
        Message::factory()->for($client)->incoming()->create(['received_at' => now()]);
        Message::factory()->for($client)->incoming()->create(['received_at' => now()]);
        Message::factory()->for($client)->outgoing()->create(['sent_at' => now()]);
        Message::factory()->for($client)->incoming()->create(['received_at' => now()->subDay()]);

        $metrics = app(DashboardMetricsService::class)->collect();

        $this->assertSame(2, $metrics['responses_today']);
    }

    public function test_metrics_count_orders_pending_and_reviewed(): void
    {
        $client = Client::factory()->create();
        Order::factory()->for($client)->create();
        Order::factory()->for($client)->create();
        Order::factory()->for($client)->reviewed('approved')->create(['reviewed_at' => now()]);
        Order::factory()->for($client)->reviewed('doubtful')->create(['reviewed_at' => now()->subDay()]);

        $metrics = app(DashboardMetricsService::class)->collect();

        $this->assertSame(2, $metrics['orders_pending_review']);
        $this->assertSame(1, $metrics['orders_reviewed_today']);
    }

    public function test_metrics_count_whatsapp_errors_today(): void
    {
        $client = Client::factory()->create();
        Message::factory()->for($client)->failed()->create(['created_at' => now()]);
        Message::factory()->for($client)->failed()->telegram()->create(['created_at' => now()]);
        Message::factory()->for($client)->outgoing()->create(['created_at' => now()]);
        Message::factory()->for($client)->failed()->create(['created_at' => now()->subDay()]);

        $metrics = app(DashboardMetricsService::class)->collect();

        $this->assertSame(1, $metrics['whatsapp_errors_today']);
    }

    public function test_recent_orders_returns_pending_only(): void
    {
        $client = Client::factory()->create();
        $pending = Order::factory()->for($client)->create();
        Order::factory()->for($client)->reviewed('approved')->create();

        $rows = app(DashboardMetricsService::class)->recentPendingOrders(5);

        $this->assertCount(1, $rows);
        $this->assertSame($pending->id, $rows->first()['order']->id);
    }
}
