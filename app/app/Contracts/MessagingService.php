<?php

namespace App\Contracts;

use App\Models\Client;
use App\Models\Message;

interface MessagingService
{
    public function name(): string;

    public function hasRealCredentials(): bool;

    public function defaultChatId(Client $client): ?string;

    public function sendMessage(Client $client, string $text): Message;

    public function sendFirstReminder(Client $client): Message;

    public function sendSecondReminder(Client $client): Message;
}
