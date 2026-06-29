<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class SchedulerRegistrationTest extends TestCase
{
    public function test_first_and_second_reminder_commands_are_scheduled(): void
    {
        $exit = Artisan::call('schedule:list');
        $output = Artisan::output();

        $this->assertSame(0, $exit);
        $this->assertStringContainsString('preventa:reminders --stage=first', $output);
        $this->assertStringContainsString('preventa:reminders --stage=second', $output);
    }
}
