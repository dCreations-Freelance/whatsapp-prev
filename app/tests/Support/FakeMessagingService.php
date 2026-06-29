<?php

namespace Tests\Support;

use App\Contracts\MessagingService;
use App\Models\Client;
use App\Models\Message;
use App\Services\Messaging\MessageStatus;

class FakeMessagingService implements MessagingService
{
    /** @var array<int, Message> */
    public array $firstReminderCalls = [];

    /** @var array<int, Message> */
    public array $secondReminderCalls = [];

    /** @var array<int, array{0: Client, 1: string}> */
    public array $sendMessageCalls = [];

    public string $providerName = 'fake';

    public bool $realCredentials = true;

    public ?string $defaultChat = null;

    /** @var array<int, string> */
    public array $firstReminderStatuses = ['sent'];

    /** @var array<int, string> */
    public array $secondReminderStatuses = ['sent'];

    private int $firstCounter = 0;

    private int $secondCounter = 0;

    public function name(): string
    {
        return $this->providerName;
    }

    public function hasRealCredentials(): bool
    {
        return $this->realCredentials;
    }

    public function defaultChatId(Client $client): ?string
    {
        return $this->defaultChat ?? $client->phone;
    }

    public function sendMessage(Client $client, string $text): Message
    {
        $this->sendMessageCalls[] = [$client, $text];

        return Message::create([
            'client_id' => $client->id,
            'provider' => $this->name(),
            'direction' => 'outgoing',
            'message_type' => 'text',
            'body' => $text,
            'status' => MessageStatus::STATUS_SENT,
            'sent_at' => now(),
            'provider_message_id' => 'fake.sent.'.uniqid('', true),
        ]);
    }

    public function sendFirstReminder(Client $client): Message
    {
        $this->firstCounter++;
        $index = $this->firstCounter - 1;

        $message = Message::create([
            'client_id' => $client->id,
            'provider' => $this->name(),
            'direction' => 'outgoing',
            'message_type' => 'template',
            'template_name' => 'first_reminder',
            'body' => 'fake first',
            'status' => $this->firstReminderStatuses[$index] ?? end($this->firstReminderStatuses),
            'sent_at' => now(),
            'provider_message_id' => 'fake.first.'.$this->firstCounter,
        ]);

        $this->firstReminderCalls[] = $message;

        return $message;
    }

    public function sendSecondReminder(Client $client): Message
    {
        $this->secondCounter++;
        $index = $this->secondCounter - 1;

        $message = Message::create([
            'client_id' => $client->id,
            'provider' => $this->name(),
            'direction' => 'outgoing',
            'message_type' => 'template',
            'template_name' => 'second_reminder',
            'body' => 'fake second',
            'status' => $this->secondReminderStatuses[$index] ?? end($this->secondReminderStatuses),
            'sent_at' => now(),
            'provider_message_id' => 'fake.second.'.$this->secondCounter,
        ]);

        $this->secondReminderCalls[] = $message;

        return $message;
    }
}
