<?php

namespace App\Console\Commands;

use App\Models\EmailQueue;
use App\Models\MaintenanceAlert;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Symfony\Component\Console\Command\Command as CommandAlias;

#[Signature('maintenance:send-alerts {--dry-run : Simula a execução sem gravar na fila ou atualizar os alertas}')]
#[Description('Verifica alertas de manutenção por data (30, 15, 1, -5 dias) ou quilometragem e enfileira os e-mails')]
class SendMaintenanceAlertsCommand extends Command
{
    /**
     * Marcos em dias relativos ao vencimento (positivo = faltam X dias, negativo = vencido há X dias).
     */
    private const array DATE_MILESTONES = [30, 15, 1, -5];

    public function handle(): int
    {
        $dryRun = (bool)$this->option('dry-run');
        $today = Carbon::today();

        if ($dryRun) {
            $this->warn('Modo simulação (--dry-run) ativado. Nenhum registro será alterado.');
        }

        $targetDates = collect(self::DATE_MILESTONES)
            ->map(fn(int $days) => $today->copy()->addDays($days)->toDateString())
            ->all();

        $queuedCount = 0;

        MaintenanceAlert::query()
            ->with(['vehicle', 'vehicle.user', 'serviceType'])
            ->where('status', 'pending')
            ->where(function ($query) use ($targetDates) {
                $query->whereIn('date_due', $targetDates)
                    ->orWhere(function ($q) {
                        $q->whereNotNull('mileage_due')
                            ->whereNull('mileage_notified_at')
                            ->whereHas('vehicle', function ($vehicleQuery) {
                                $vehicleQuery->whereColumn('vehicles.mileage', '>=', 'maintenance_alerts.mileage_due');
                            });
                    });
            })
            ->chunkById(100, function ($alerts) use ($today, $dryRun, &$queuedCount) {
                foreach ($alerts as $alert) {
                    $user = $alert->vehicle?->user;

                    if (!$user?->email) {
                        continue;
                    }

                    $daysRemaining = $alert->date_due
                        ? (int)$today->diffInDays($alert->date_due, false)
                        : null;

                    $isDateTrigger = in_array($daysRemaining, self::DATE_MILESTONES, true);

                    $currentMileage = $alert->vehicle?->mileage;
                    $isMileageTrigger = $alert->mileage_due !== null
                        && $alert->mileage_notified_at === null
                        && $currentMileage !== null
                        && $currentMileage >= $alert->mileage_due;

                    if (!$isDateTrigger && !$isMileageTrigger) {
                        continue;
                    }

                    $effectiveDays = $isDateTrigger ? $daysRemaining : null;
                    $subject = $this->buildSubject($alert->title, $effectiveDays, $isMileageTrigger);

                    if (!$dryRun) {
                        EmailQueue::create(
                            [
                                'recipient' => $user->email,
                                'subject'   => $subject,
                                'template'  => 'maintenance-alert',
                                'status'    => 'pending',
                                'attempts'  => 0,
                                'payload'   => [
                                    'user_name'         => $user->name,
                                    'alert_id'          => $alert->id,
                                    'alert_title'       => $alert->title,
                                    'alert_description' => $alert->description,
                                    'service_type'      => $alert->serviceType?->name,
                                    'vehicle_name'      => $alert->vehicle?->model,
                                    'vehicle_plate'     => $alert->vehicle?->plate,
                                    'date_due'          => $alert->date_due?->format('d/m/Y'),
                                    'days_remaining'    => $effectiveDays,
                                    'mileage_due'       => $alert->mileage_due,
                                    'current_mileage'   => $currentMileage,
                                    'mileage_reached'   => $isMileageTrigger,
                                ],
                            ]
                        );

                        if ($isMileageTrigger) {
                            $alert->updateQuietly(
                                [
                                    'mileage_notified_at' => now(),
                                ]
                            );
                        }
                    }

                    $queuedCount++;
                    $this->line("<info>✔</info> Alerta #{$alert->id} ({$subject}) -> {$alert->user->email}");
                }
            });

        if ($queuedCount === 0) {
            $this->info('Nenhum alerta de manutenção elegível encontrado hoje.');
        }
        else {
            $this->info("Total enfileirado: {$queuedCount} e-mail(s).");
        }

        return CommandAlias::SUCCESS;
    }

    private function buildSubject(string $title, ?int $daysRemaining, bool $mileageReached): string
    {
        return match (true) {
            $daysRemaining !== null && $daysRemaining < 0
            => "Manutenção vencida: {$title}",
            $daysRemaining === 1
            => "Manutenção vence amanhã: {$title}",
            $daysRemaining !== null
            => "Manutenção em {$daysRemaining} dias: {$title}",
            $mileageReached
            => "Quilometragem atingida: {$title}",
            default
            => "Alerta de manutenção: {$title}",
        };
    }
}
