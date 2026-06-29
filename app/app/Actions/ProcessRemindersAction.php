<?php

namespace App\Actions;

use App\Contracts\MessagingService;
use App\Models\Client;
use App\Models\Message;
use App\Models\ReminderLog;
use App\Support\ReminderStatus;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use InvalidArgumentException;

class ProcessRemindersAction
{
    public const STAGE_FIRST = 'first';

    public const STAGE_SECOND = 'second';

    public const STAGES = [self::STAGE_FIRST, self::STAGE_SECOND];

    public function __construct(private readonly MessagingService $messagingService) {}

    public function execute(
        string $stage,
        ?string $visitDay = null,
        bool $dryRun = false,
        bool $force = false,
    ): ProcessRemindersResult {
        $stage = Str::lower($stage);

        if (! in_array($stage, self::STAGES, true)) {
            throw new InvalidArgumentException("Etapa de recordatorio no valida: {$stage}");
        }

        $day = $this->resolveDay($visitDay);
        $result = new ProcessRemindersResult($stage, $day);

        if ($stage === self::STAGE_FIRST) {
            return $this->processFirst($day, $dryRun, $force, $result);
        }

        return $this->processSecond($dryRun, $force, $result);
    }

    private function processFirst(string $day, bool $dryRun, bool $force, ProcessRemindersResult $result): ProcessRemindersResult
    {
        $clients = $this->selectFirstReminderCandidates($day);

        if ($dryRun) {
            Log::info('Recordatorios [first]: dry-run.', [
                'day' => $day,
                'candidates' => $clients->count(),
            ]);

            return $result->withSkipped($clients->count());
        }

        foreach ($clients as $client) {
            if (! $force && $this->alreadyHasReminderToday($client, 'first_reminder')) {
                $result = $result->withSkipped();

                continue;
            }

            $log = ReminderLog::create([
                'client_id' => $client->id,
                'reminder_type' => 'first_reminder',
                'provider' => $this->messagingService->name(),
                'status' => ReminderStatus::PENDING,
                'scheduled_for' => Carbon::now(),
            ]);

            $message = $this->messagingService->sendFirstReminder($client);

            $result = $this->recordOutcome($log, $message, $result);
        }

        Log::info('Recordatorios [first]: finalizados.', [
            'day' => $day,
            'sent' => $result->sent,
            'failed' => $result->failed,
            'skipped' => $result->skipped,
        ]);

        return $result;
    }

    private function processSecond(bool $dryRun, bool $force, ProcessRemindersResult $result): ProcessRemindersResult
    {
        $gapHours = (int) config('preventa.reminders.gap_hours', 4);
        $threshold = Carbon::now()->subHours($gapHours);

        $firstLogs = $this->selectSecondReminderCandidates($threshold);

        if ($dryRun) {
            Log::info('Recordatorios [second]: dry-run.', [
                'gap_hours' => $gapHours,
                'candidates' => $firstLogs->count(),
            ]);

            return $result->withSkipped($firstLogs->count());
        }

        foreach ($firstLogs as $firstLog) {
            $client = $firstLog->client;

            if ($client === null) {
                continue;
            }

            if (! $force && $this->alreadyHasReminderToday($client, 'second_reminder')) {
                $result = $result->withSkipped();

                continue;
            }

            $firstLog->update(['status' => ReminderStatus::NO_RESPONSE]);
            $result = $result->withNoResponse();

            $secondLog = ReminderLog::create([
                'client_id' => $client->id,
                'reminder_type' => 'second_reminder',
                'provider' => $this->messagingService->name(),
                'status' => ReminderStatus::PENDING,
                'scheduled_for' => Carbon::now(),
            ]);

            $message = $this->messagingService->sendSecondReminder($client);

            $result = $this->recordOutcome($secondLog, $message, $result);
        }

        Log::info('Recordatorios [second]: finalizados.', [
            'gap_hours' => $gapHours,
            'sent' => $result->sent,
            'failed' => $result->failed,
            'skipped' => $result->skipped,
            'marked_no_response' => $result->markedNoResponse,
        ]);

        return $result;
    }

    /**
     * @return Collection<int, Client>
     */
    private function selectFirstReminderCandidates(string $day): Collection
    {
        return Client::query()
            ->where('visit_day', $day)
            ->where('is_active', true)
            ->where('consent_status', 'approved')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return Collection<int, ReminderLog>
     */
    private function selectSecondReminderCandidates(Carbon $threshold): Collection
    {
        return ReminderLog::query()
            ->with('client')
            ->where('reminder_type', 'first_reminder')
            ->where('status', ReminderStatus::SENT)
            ->whereNull('responded_at')
            ->where('sent_at', '<=', $threshold)
            ->whereDate('scheduled_for', Carbon::today())
            ->orderBy('id')
            ->get();
    }

    private function alreadyHasReminderToday(Client $client, string $type): bool
    {
        return ReminderLog::query()
            ->where('client_id', $client->id)
            ->where('reminder_type', $type)
            ->whereDate('scheduled_for', Carbon::today())
            ->exists();
    }

    private function recordOutcome(ReminderLog $log, Message $message, ProcessRemindersResult $result): ProcessRemindersResult
    {
        $status = ReminderStatus::fromMessageStatus($message->status);
        $sentAt = $message->sent_at;

        $log->update([
            'status' => $status,
            'provider' => $message->provider,
            'provider_message_id' => $message->provider_message_id,
            'message_id' => $message->id,
            'sent_at' => $sentAt,
        ]);

        return match ($status) {
            ReminderStatus::SENT, ReminderStatus::PENDING => $result->withSent(),
            default => $result->withFailed(),
        };
    }

    private function resolveDay(?string $visitDay): string
    {
        $validDays = array_keys((array) config('preventa.days'));

        if ($visitDay !== null) {
            $day = Str::lower($visitDay);

            if (! in_array($day, $validDays, true)) {
                throw new InvalidArgumentException("Dia de visita no valido: {$visitDay}");
            }

            return $day;
        }

        $today = Str::lower(Carbon::now()->format('l'));

        if (! in_array($today, $validDays, true)) {
            throw new InvalidArgumentException("Dia actual no soportado por el sistema: {$today}");
        }

        return $today;
    }
}
