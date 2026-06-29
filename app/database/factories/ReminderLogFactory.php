<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\ReminderLog;
use Illuminate\Database\Eloquent\Factories\Factory;

class ReminderLogFactory extends Factory
{
    protected $model = ReminderLog::class;

    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'reminder_type' => 'first_reminder',
            'provider' => 'whatsapp',
            'status' => 'pending',
            'provider_message_id' => null,
            'message_id' => null,
            'scheduled_for' => now(),
            'sent_at' => null,
            'responded_at' => null,
        ];
    }

    public function firstReminder(): static
    {
        return $this->state(fn () => [
            'reminder_type' => 'first_reminder',
        ]);
    }

    public function secondReminder(): static
    {
        return $this->state(fn () => [
            'reminder_type' => 'second_reminder',
        ]);
    }

    public function sent(): static
    {
        return $this->state(fn () => [
            'status' => 'sent',
            'sent_at' => now(),
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn () => [
            'status' => 'failed',
            'sent_at' => null,
        ]);
    }

    public function responded(): static
    {
        return $this->state(fn () => [
            'status' => 'responded',
            'responded_at' => now(),
            'sent_at' => now()->subMinutes(5),
        ]);
    }

    public function noResponse(): static
    {
        return $this->state(fn () => [
            'status' => 'no_response',
            'sent_at' => now()->subHours(5),
        ]);
    }

    public function forProvider(string $provider): static
    {
        return $this->state(fn () => [
            'provider' => $provider,
        ]);
    }
}
