<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Message;
use Illuminate\Database\Eloquent\Factories\Factory;

class MessageFactory extends Factory
{
    protected $model = Message::class;

    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'provider' => 'whatsapp',
            'direction' => 'outgoing',
            'provider_message_id' => 'wamid.'.fake()->bothify('#####################'),
            'message_type' => 'template',
            'template_name' => 'first_reminder',
            'body' => fake()->sentence(),
            'status' => 'sent',
            'error_code' => null,
            'error_message' => null,
            'sent_at' => now(),
            'delivered_at' => null,
            'read_at' => null,
            'received_at' => null,
        ];
    }

    public function incoming(): static
    {
        return $this->state(fn () => [
            'direction' => 'incoming',
            'message_type' => 'text',
            'template_name' => null,
            'status' => 'received',
            'received_at' => now(),
        ]);
    }

    public function outgoing(): static
    {
        return $this->state(fn () => [
            'direction' => 'outgoing',
            'message_type' => 'template',
            'status' => 'sent',
            'sent_at' => now(),
        ]);
    }

    public function delivered(): static
    {
        return $this->state(fn () => [
            'status' => 'delivered',
            'sent_at' => now()->subMinute(),
            'delivered_at' => now(),
        ]);
    }

    public function read(): static
    {
        return $this->state(fn () => [
            'status' => 'read',
            'sent_at' => now()->subMinutes(2),
            'delivered_at' => now()->subMinute(),
            'read_at' => now(),
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn () => [
            'status' => 'error',
            'error_code' => '131031',
            'error_message' => 'Numero de telefono no registrado en WhatsApp.',
            'sent_at' => null,
        ]);
    }

    public function forProvider(string $provider): static
    {
        return $this->state(fn () => [
            'provider' => $provider,
        ]);
    }

    public function telegram(): static
    {
        return $this->state(fn () => [
            'provider' => 'telegram',
            'provider_message_id' => (string) fake()->numberBetween(1, 999999999),
            'message_type' => 'text',
            'template_name' => null,
        ]);
    }
}
