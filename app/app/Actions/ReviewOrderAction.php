<?php

namespace App\Actions;

use App\Models\Order;
use App\Models\User;
use InvalidArgumentException;

class ReviewOrderAction
{
    public const REVIEW_STATUSES = [
        'approved',
        'doubtful',
        'discarded',
    ];

    public function execute(Order $order, User $reviewer, string $status, array $data): Order
    {
        if (! in_array($status, self::REVIEW_STATUSES, true)) {
            throw new InvalidArgumentException('Estado de revision no valido.');
        }

        $order->update([
            'status' => $status,
            'final_order' => $data['final_order'] ?? $order->final_order,
            'human_notes' => $data['human_notes'] ?? $order->human_notes,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
        ]);

        return $order->refresh();
    }
}
