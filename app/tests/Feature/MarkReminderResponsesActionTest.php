<?php

namespace Tests\Feature;

use App\Actions\MarkReminderResponsesAction;
use App\Models\Client;
use App\Models\ReminderLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class MarkReminderResponsesActionTest extends TestCase
{
    use RefreshDatabase;

    public function test_marks_pending_and_sent_reminders_as_responded(): void
    {
        $now = Carbon::parse('2026-06-29 12:00:00');
        Carbon::setTestNow($now);

        $client = Client::factory()->create();
        $pending = ReminderLog::factory()->firstReminder()->create(['client_id' => $client->id]);
        $sent = ReminderLog::factory()->firstReminder()->sent()->create(['client_id' => $client->id]);

        $count = $this->action()->execute($client->fresh(), $now);

        Carbon::setTestNow();

        $this->assertSame(2, $count);
        $this->assertSame('responded', $pending->fresh()->status);
        $this->assertSame('responded', $sent->fresh()->status);
        $this->assertNotNull($sent->fresh()->responded_at);
    }

    public function test_does_not_mark_failed_or_no_response_reminders(): void
    {
        $client = Client::factory()->create();
        $failed = ReminderLog::factory()->firstReminder()->failed()->create(['client_id' => $client->id]);
        $noResponse = ReminderLog::factory()->firstReminder()->noResponse()->create(['client_id' => $client->id]);

        $now = Carbon::now();
        $count = $this->action()->execute($client, $now);

        $this->assertSame(0, $count);
        $this->assertSame('failed', $failed->fresh()->status);
        $this->assertSame('no_response', $noResponse->fresh()->status);
    }

    public function test_does_not_mark_reminders_scheduled_after_message(): void
    {
        $client = Client::factory()->create();
        $future = ReminderLog::factory()->firstReminder()->sent()->create([
            'client_id' => $client->id,
            'scheduled_for' => Carbon::now()->addHours(2),
        ]);

        $count = $this->action()->execute($client, Carbon::now());

        $this->assertSame(0, $count);
        $this->assertSame('sent', $future->fresh()->status);
        $this->assertNull($future->fresh()->responded_at);
    }

    public function test_idempotent_when_called_twice(): void
    {
        $client = Client::factory()->create();
        ReminderLog::factory()->firstReminder()->sent()->create(['client_id' => $client->id]);

        $now = Carbon::now();
        $first = $this->action()->execute($client, $now);
        $second = $this->action()->execute($client, $now);

        $this->assertSame(1, $first);
        $this->assertSame(0, $second);
    }

    public function test_only_targets_clients_reminders(): void
    {
        $clientA = Client::factory()->create();
        $clientB = Client::factory()->create();
        ReminderLog::factory()->firstReminder()->sent()->create(['client_id' => $clientA->id]);
        ReminderLog::factory()->firstReminder()->sent()->create(['client_id' => $clientB->id]);

        $now = Carbon::now();
        $count = $this->action()->execute($clientA, $now);

        $this->assertSame(1, $count);
        $this->assertSame('responded', $clientA->reminderLogs()->first()->fresh()->status);
        $this->assertSame('sent', $clientB->reminderLogs()->first()->fresh()->status);
    }

    private function action(): MarkReminderResponsesAction
    {
        return $this->app->make(MarkReminderResponsesAction::class);
    }
}
