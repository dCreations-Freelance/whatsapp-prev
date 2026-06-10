<?php

namespace App\Actions;

use App\Models\Client;
use App\Services\WhatsApp\WhatsAppService;
use Illuminate\Support\Collection;

class SendDailyRemindersAction
{
    public function __construct(private readonly WhatsAppService $whatsAppService) {}

    public function execute(string $visitDay): Collection
    {
        return Client::query()
            ->where('visit_day', $visitDay)
            ->where('is_active', true)
            ->where('consent_status', 'approved')
            ->get()
            ->map(fn (Client $client) => $this->whatsAppService->sendFirstReminder($client));
    }
}
