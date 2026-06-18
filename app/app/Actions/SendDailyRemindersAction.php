<?php

namespace App\Actions;

use App\Contracts\MessagingService;
use App\Models\Client;
use App\Models\Message;
use Illuminate\Support\Collection;

class SendDailyRemindersAction
{
    public function __construct(private readonly MessagingService $messagingService) {}

    /**
     * @return Collection<int, Message>
     */
    public function execute(string $visitDay): Collection
    {
        return Client::query()
            ->where('visit_day', $visitDay)
            ->where('is_active', true)
            ->where('consent_status', 'approved')
            ->get()
            ->map(fn (Client $client) => $this->messagingService->sendFirstReminder($client));
    }
}
