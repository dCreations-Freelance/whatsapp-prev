<?php

namespace Tests\Feature;

use App\Contracts\MessagingService;
use App\Models\Client;
use App\Models\ReminderLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Tests\Support\FakeMessagingService;
use Tests\TestCase;

class SendRemindersCommandTest extends TestCase
{
    use RefreshDatabase;

    private FakeMessagingService $messaging;

    protected function setUp(): void
    {
        parent::setUp();

        $this->messaging = new FakeMessagingService;
        $this->app->instance(MessagingService::class, $this->messaging);
    }

    public function test_first_stage_sends_reminder(): void
    {
        Client::factory()->withConsent()->create(['visit_day' => 'monday']);

        $exit = Artisan::call('preventa:reminders', ['--day' => 'monday', '--stage' => 'first']);
        $output = Artisan::output();

        $this->assertSame(0, $exit);
        $this->assertStringContainsString('Primer recordatorio', $output);
        $this->assertStringContainsString('enviados=1', $output);
        $this->assertCount(1, $this->messaging->firstReminderCalls);
    }

    public function test_dry_run_does_not_dispatch(): void
    {
        Client::factory()->withConsent()->create(['visit_day' => 'monday']);

        $exit = Artisan::call('preventa:reminders', [
            '--day' => 'monday',
            '--stage' => 'first',
            '--dry-run' => true,
        ]);
        $output = Artisan::output();

        $this->assertSame(0, $exit);
        $this->assertStringContainsString('Modo dry-run', $output);
        $this->assertCount(0, $this->messaging->firstReminderCalls);
    }

    public function test_invalid_day_returns_failure(): void
    {
        $exit = Artisan::call('preventa:reminders', ['--day' => 'funday', '--stage' => 'first']);
        $output = Artisan::output();

        $this->assertSame(1, $exit);
        $this->assertStringContainsString('Dia de visita no valido', $output);
    }

    public function test_invalid_stage_returns_failure(): void
    {
        $exit = Artisan::call('preventa:reminders', ['--stage' => 'third']);
        $output = Artisan::output();

        $this->assertSame(1, $exit);
        $this->assertStringContainsString('Etapa de recordatorio no valida', $output);
    }

    public function test_second_stage_prints_no_response_counter(): void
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

        $exit = Artisan::call('preventa:reminders', ['--stage' => 'second']);
        $output = Artisan::output();

        $this->assertSame(0, $exit);
        $this->assertStringContainsString('Segundo recordatorio', $output);
        $this->assertStringContainsString('marcados_no_response=1', $output);
    }
}
