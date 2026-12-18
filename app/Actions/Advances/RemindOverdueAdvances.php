<?php

declare(strict_types=1);

namespace App\Actions\Advances;

use App\Enums\AdvanceStatus;
use App\Models\Advance;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Spatie\Permission\PermissionRegistrar;

/**
 * Alerte quand une avance n'est pas justifiée après le délai de
 * l'organisation (CDC v2.5 §6.6) : le bénéficiaire et le service financier
 * sont prévenus une fois.
 */
final class RemindOverdueAdvances
{
    public function handle(?Carbon $today = null): int
    {
        $today = ($today ?? now())->startOfDay();
        $sent = 0;

        Advance::query()
            ->where('status', AdvanceStatus::Versee->value)
            ->whereNull('overdue_notified_at')
            ->whereDate('justify_by', '<', $today)
            ->chunkById(200, function (Collection $advances) use ($today, &$sent): void {
                foreach ($advances as $advance) {
                    /** @var Advance $advance */
                    if (! $advance->isOverdue($today)) {
                        continue;
                    }

                    app(PermissionRegistrar::class)->setPermissionsTeamId($advance->organization_id);
                    $body = "« {$advance->purpose} » : ".AdvanceWorkflow::gnf($advance->remainingToJustify())
                        .' restent à justifier ou à rembourser depuis le '.$advance->justify_by?->format('d/m/Y').'.';

                    $recipients = AdvanceWorkflow::financeTeam($advance);

                    if ($advance->beneficiary instanceof User) {
                        $recipients = $recipients->push($advance->beneficiary)->unique('id');
                    }

                    foreach ($recipients as $user) {
                        AdvanceWorkflow::notify($user, $advance, 'Avance à justifier en retard', $body, 'danger');
                        $sent++;
                    }

                    $advance->forceFill(['overdue_notified_at' => now()])->saveQuietly();
                }
            });

        return $sent;
    }
}
