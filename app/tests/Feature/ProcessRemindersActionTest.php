<?php

namespace Tests\Feature;

use App\Actions\ProcessRemindersAction;
use App\Contracts\MessagingService;
use App\Models\Client;
use App\Models\ReminderLog;
use App\Services\Messaging\MessageStatus;
use App\Support\ReminderStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Support\FakeMessagingService;
use Tests\TestCase;

class ProcessRemindersActionTest extends TestCase
{
    use RefreshDatabase;

    private FakeMessagingService $messaging;

    protected function setUp(): void
    {
        parent::setUp();

        $this->messaging = new FakeMessagingService;
        $this->app->instance(MessagingService::class, $this->messaging);
    }

    public function test_first_stage_only_targets_active_clients_with_consent_for_visit_day(): void
    {
        $eligible = Client::factory()->withConsent()->create(['visit_day' => 'monday']);
        Client::factory()->withConsent()->create(['visit_day' => 'tuesday']);
        Client::factory()->create([
            'visit_day' => 'monday',
            'is_active' => false,
            'consent_status' => 'approved',
        ]);
        Client::factory()->create([
            'visit_day' => 'monday',
            'is_active' => true,
            'consent_status' => 'denied',
        ]);

        $result = $this->action()->execute('first', 'monday');

        $this->assertSame(1, $result->sent);
        $this->assertSame(0, $result->failed);
        $this->assertSame(0, $result->skipped);
        $this->assertCount(1, $this->messaging->firstReminderCalls);
        $this->assertSame($eligible->id, $this->messaging->firstReminderCalls[0]->client_id);
    }

    public function test_first_stage_is_idempotent_within_same_day(): void
    {
        Client::factory()->withConsent()->create(['visit_day' => 'monday']);

        $this->action()->execute('first', 'monday');
        $second = $this->action()->execute('first', 'monday');

        $this->assertSame(0, $second->sent);
        $this->assertSame(1, $second->skipped);
        $this->assertCount(1, $this->messaging->firstReminderCalls);
        $this->assertSame(1, ReminderLog::query()->where('reminder_type', 'first_reminder')->count());
    }

    public function test_first_stage_force_option_resends_even_if_already_logged(): void
    {
        Client::factory()->withConsent()->create(['visit_day' => 'monday']);

        $this->action()->execute('first', 'monday');
        $this->action()->execute('first', 'monday', force: true);

        $this->assertCount(2, $this->messaging->firstReminderCalls);
        $this->assertSame(2, ReminderLog::query()->where('reminder_type', 'first_reminder')->count());
    }

    public function test_first_stage_dry_run_does_not_persist_or_send(): void
    {
        Client::factory()->withConsent()->create(['visit_day' => 'monday']);

        $result = $this->action()->execute('first', 'monday', dryRun: true);

        $this->assertSame(0, $result->sent);
        $this->assertSame(1, $result->skipped);
        $this->assertCount(0, $this->messaging->firstReminderCalls);
        $this->assertSame(0, ReminderLog::query()->count());
    }

    public function test_first_stage_records_failure_when_provider_errors(): void
    {
        Client::factory()->withConsent()->create(['visit_day' => 'monday']);
        $this->messaging->firstReminderStatuses = ['error'];

        $result = $this->action()->execute('first', 'monday');

        $this->assertSame(0, $result->sent);
        $this->assertSame(1, $result->failed);

        $log = ReminderLog::query()->firstOrFail();
        $this->assertSame(ReminderStatus::FAILED, $log->status);
        $this->assertNotNull($log->message_id);
    }

    public function test_first_stage_records_pending_when_no_credentials(): void
    {
        Client::factory()->withConsent()->create(['visit_day' => 'monday']);
        $this->messaging->firstReminderStatuses = [MessageStatus::STATUS_PENDING_CREDENTIALS];

        $result = $this->action()->execute('first', 'monday');

        $this->assertSame(1, $result->sent);
        $this->assertSame(0, $result->failed);

        $log = ReminderLog::query()->firstOrFail();
        $this->assertSame(ReminderStatus::PENDING, $log->status);
    }

    public function test_second_stage_only_targets_first_reminders_with_no_response(): void
    {
        $client = Client::factory()->withConsent()->create();

        ReminderLog::factory()
            ->firstReminder()
            ->sent()
            ->create([
                'client_id' => $client->id,
                'sent_at' => Carbon::now()->subHours(5),
                'scheduled_for' => Carbon::now()->subHours(5),
            ]);

        ReminderLog::factory()
            ->firstReminder()
            ->sent()
            ->responded()
            ->create([
                'client_id' => Client::factory()->withConsent()->create()->id,
                'sent_at' => Carbon::now()->subHours(5),
                'scheduled_for' => Carbon::now()->subHours(5),
            ]);

        $result = $this->action()->execute('second');

        $this->assertSame(1, $result->sent);
        $this->assertSame(1, $result->markedNoResponse);
        $this->assertCount(1, $this->messaging->secondReminderCalls);

        $firstLog = ReminderLog::query()->where('reminder_type', 'first_reminder')->firstOrFail();
        $this->assertSame(ReminderStatus::NO_RESPONSE, $firstLog->status);
    }

    public function test_second_stage_skips_first_reminders_recently_sent(): void
    {
        $client = Client::factory()->withConsent()->create();

        ReminderLog::factory()
            ->firstReminder()
            ->sent()
            ->create([
                'client_id' => $client->id,
                'sent_at' => Carbon::now()->subMinutes(10),
                'scheduled_for' => Carbon::now()->subMinutes(10),
            ]);

        $result = $this->action()->execute('second');

        $this->assertSame(0, $result->sent);
        $this->assertCount(0, $this->messaging->secondReminderCalls);
    }

    public function test_second_stage_is_idempotent_within_same_day(): void
    {
        $client = Client::factory()->withConsent()->create();
        ReminderLog::factory()
            ->firstReminder()
            ->sent()
            ->create([
                'client_id' => $client->id,
                'sent_at' => Carbon::now()->subHours(5),
                'scheduled_for' => Carbon::now()->subHours(5),
            ]);

        $this->action()->execute('second');
        $second = $this->action()->execute('second');

        $this->assertSame(0, $second->sent);
        $this->assertCount(1, $this->messaging->secondReminderCalls);
    }

    public function test_invalid_stage_throws(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->action()->execute('third');
    }

    public function test_invalid_day_throws(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->action()->execute('first', 'funday');
    }

    private function action(): ProcessRemindersAction
    {
        return $this->app->make(ProcessRemindersAction::class);
    }
}
