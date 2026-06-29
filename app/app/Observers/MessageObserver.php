<?php

namespace App\Observers;

use App\Actions\MarkReminderResponsesAction;
use App\Models\Message;
use Carbon\Carbon;

class MessageObserver
{
    public function __construct(private readonly MarkReminderResponsesAction $markResponses) {}

    public function created(Message $message): void
    {
        if ($message->direction !== 'incoming') {
            return;
        }

        $client = $message->client;

        if ($client === null) {
            return;
        }

        $receivedAt = $message->received_at instanceof \DateTimeInterface
            ? \Illuminate\Support\Carbon::instance($message->received_at)
            : Carbon::now();

        $this->markResponses->execute($client, $receivedAt);
    }
}
