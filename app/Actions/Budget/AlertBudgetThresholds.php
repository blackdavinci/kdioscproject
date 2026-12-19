<?php

declare(strict_types=1);

namespace App\Actions\Budget;

use App\Models\BudgetLine;
use App\Models\User;
use App\Notifications\TaskMailNotice;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Support\Collection;
use Spatie\Permission\PermissionRegistrar;

/**
 * Alerte budgétaire proactive (RGD-06, complète RGB-07) : notifie le responsable
 * financier et l'admin de chaque organisation à deux paliers : le seuil de la
 * ligne (80 % par défaut), puis 100 % (CDC v2.5 §6.6). `alert_level` retient le
 * dernier palier notifié (réarmé quand la ligne redescend). S'exécute hors
 * contexte tenant.
 */
class AlertBudgetThresholds
{
    public function handle(): int
    {
        $notified = 0;

        BudgetLine::query()->with('project')->chunkById(200, function (Collection $lines) use (&$notified): void {
            foreach ($lines as $line) {
                /** @var BudgetLine $line */
                $level = self::level($line);

                // Palier franchi vers le haut : on prévient. Vers le bas : on
                // réarme, pour prévenir à nouveau au prochain franchissement.
                if ($level > $line->alert_level) {
                    $notified += $this->notifyLine($line, $level);
                    $line->forceFill(['alert_level' => $level, 'alert_notified_at' => now()])->save();
                } elseif ($level < $line->alert_level) {
                    $line->forceFill(['alert_level' => $level, 'alert_notified_at' => $level === 0 ? null : $line->alert_notified_at])->save();
                }
            }
        });

        return $notified;
    }

    /** 0 sous le seuil, 1 seuil de la ligne atteint, 2 budget de la ligne épuisé (100 %). */
    public static function level(BudgetLine $line): int
    {
        $rate = $line->consumptionRate();

        return match (true) {
            $rate !== null && $rate >= 1 => 2,
            $line->isOverThreshold() => 1,
            default => 0,
        };
    }

    private function notifyLine(BudgetLine $line, int $level): int
    {
        $rate = $line->consumptionRate();
        $percent = $rate !== null ? round($rate * 100) : 0;
        $projectTitle = (string) data_get($line, 'project.title', '—');
        $message = match (true) {
            $line->isOverspent() => "Dépassement de budget sur « {$line->label} » ({$projectTitle}) : {$percent} %.",
            $level === 2 => "Budget épuisé sur « {$line->label} » ({$projectTitle}) : 100 %.",
            default => "Seuil d'alerte atteint sur « {$line->label} » ({$projectTitle}) : {$percent} %.",
        };

        app(PermissionRegistrar::class)->setPermissionsTeamId($line->organization_id);

        $recipients = User::query()
            ->where('organization_id', $line->organization_id)
            ->get()
            ->filter(fn (User $u): bool => $u->hasAnyRole(['admin', 'responsable_financier']));

        $count = 0;
        foreach ($recipients as $user) {
            FilamentNotification::make()
                ->warning()
                ->title('Alerte budgétaire')
                ->body($message)
                ->sendToDatabase($user);

            if (filled($user->email)) {
                $user->notify(new TaskMailNotice('Alerte budgétaire', $message));
            }

            $count++;
        }

        return $count;
    }
}
