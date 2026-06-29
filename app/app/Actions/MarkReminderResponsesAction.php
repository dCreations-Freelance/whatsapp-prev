<?php

namespace App\Actions;

use App\Models\Client;
use App\Models\ReminderLog;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Log;

class MarkReminderResponsesAction
{
    /**
     * Marca como responded todos los ReminderLog del cliente que estuvieran
     * pendientes o enviados y que no tengan fecha de respuesta previa, siempre
     * que el recordatorio sea anterior o igual al momento del mensaje entrante.
     *
     * Devuelve cuantos registros se han actualizado.
     */
    public function execute(Client $client, CarbonInterface $receivedAt): int
    {
        $updated = ReminderLog::query()
            ->where('client_id', $client->id)
            ->whereIn('status', ['pending', 'sent'])
            ->whereNull('responded_at')
            ->where(function ($q) use ($receivedAt) {
                $q->whereNull('scheduled_for')
                    ->orWhere('scheduled_for', '<=', $receivedAt);
            })
            ->update([
                'status' => 'responded',
                'responded_at' => $receivedAt,
            ]);

        if ($updated > 0) {
            Log::info('Recordatorios marcados como responded.', [
                'client_id' => $client->id,
                'count' => $updated,
                'received_at' => $receivedAt->toIso8601String(),
            ]);
        }

        return $updated;
    }
}
