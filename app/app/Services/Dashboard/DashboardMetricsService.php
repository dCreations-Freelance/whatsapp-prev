<?php

namespace App\Services\Dashboard;

use App\Models\Client;
use App\Models\Message;
use App\Models\Order;
use App\Models\ReminderLog;
use App\Support\Days;
use App\Support\ReminderStatus;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class DashboardMetricsService
{
    public function collect(): array
    {
        $now = Carbon::now();

        return [
            'reminders_sent_today' => $this->remindersSentToday(),
            'pending_clients_today' => $this->pendingClientsToday(),
            'responses_today' => $this->responsesToday(),
            'orders_pending_review' => $this->ordersPendingReview(),
            'orders_reviewed_today' => $this->ordersReviewedToday($now),
            'whatsapp_errors_today' => $this->whatsappErrorsToday(),
            'current_day_key' => Days::currentKey(),
            'current_day_label' => Days::currentLabel(),
            'generated_at' => $now,
        ];
    }

    /**
     * @return Collection<int, array{order: Order, client: Client|null}>
     */
    public function recentPendingOrders(int $limit = 5): Collection
    {
        return Order::query()
            ->with('client')
            ->where('status', 'pending_review')
            ->latest()
            ->limit($limit)
            ->get()
            ->map(fn (Order $order) => [
                'order' => $order,
                'client' => $order->client,
            ]);
    }

    /**
     * @return Collection<int, Message>
     */
    public function recentMessages(int $limit = 5): Collection
    {
        return Message::query()
            ->with('client')
            ->latest('created_at')
            ->limit($limit)
            ->get();
    }

    public function remindersSentToday(): int
    {
        return ReminderLog::query()
            ->whereIn('reminder_type', ReminderStatus::TYPES)
            ->where('status', ReminderStatus::SENT)
            ->whereDate('sent_at', Carbon::today())
            ->count();
    }

    public function pendingClientsToday(): int
    {
        return Client::query()
            ->where('visit_day', Days::currentKey())
            ->where('is_active', true)
            ->where('consent_status', 'approved')
            ->count();
    }

    public function responsesToday(): int
    {
        return Message::query()
            ->where('direction', 'incoming')
            ->whereDate('received_at', Carbon::today())
            ->count();
    }

    public function ordersPendingReview(): int
    {
        return Order::query()
            ->where('status', 'pending_review')
            ->count();
    }

    public function ordersReviewedToday(Carbon $now): int
    {
        return Order::query()
            ->whereIn('status', ['approved', 'doubtful', 'discarded'])
            ->whereDate('reviewed_at', $now)
            ->count();
    }

    public function whatsappErrorsToday(): int
    {
        return Message::query()
            ->where('provider', 'whatsapp')
            ->whereIn('status', ['error', 'failed'])
            ->whereDate('created_at', Carbon::today())
            ->count();
    }
}
