<?php

namespace App\Console\Commands;

use App\Actions\ProcessRemindersAction;
use App\Actions\ProcessRemindersResult;
use Illuminate\Console\Command;
use InvalidArgumentException;

class SendRemindersCommand extends Command
{
    protected $signature = 'preventa:reminders
        {--day= : Dia de visita (lunes..domingo). Por defecto el dia actual}
        {--stage=first : Etapa del recordatorio (first|second)}
        {--dry-run : Lista candidatos sin enviar ni persistir}
        {--force : Reenviar aunque ya exista un ReminderLog del mismo tipo hoy}';

    protected $description = 'Envia recordatorios de pedidos a clientes segun su dia de visita';

    public function handle(ProcessRemindersAction $action): int
    {
        $stage = (string) $this->option('stage');
        $day = $this->option('day');
        $dryRun = (bool) $this->option('dry-run');
        $force = (bool) $this->option('force');

        try {
            $result = $action->execute($stage, $day, $dryRun, $force);
        } catch (InvalidArgumentException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->printSummary($result, $dryRun);

        return self::SUCCESS;
    }

    private function printSummary(ProcessRemindersResult $result, bool $dryRun): void
    {
        $stageLabel = $result->stage === 'first' ? 'Primer recordatorio' : 'Segundo recordatorio';
        $dayLabel = config("preventa.days.{$result->visitDay}", $result->visitDay);

        $this->info(sprintf(
            '[%s] dia=%s | enviados=%d | fallidos=%d | omitidos=%d | marcados_no_response=%d',
            $stageLabel,
            $dayLabel,
            $result->sent,
            $result->failed,
            $result->skipped,
            $result->markedNoResponse,
        ));

        if ($dryRun) {
            $this->line('Modo dry-run: no se ha enviado ni persistido nada.');
        }

        if ($result->total() === 0 && ! $dryRun) {
            $this->line('Sin candidatos para esta etapa/dia.');
        }
    }
}
