<?php

declare(strict_types=1);

namespace App\Actions\Organization;

use App\Filament\App\Resources\InstitutionalDocuments\InstitutionalDocumentResource;
use App\Models\InstitutionalDocument;
use App\Models\Organization;
use App\Models\User;
use App\Notifications\TaskMailNotice;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Spatie\Permission\PermissionRegistrar;

/**
 * Rappel avant échéance des documents institutionnels (CDC v2.5 §6.1) : dès que la
 * date d'expiration entre dans la fenêtre `reminder_days_before`, les administrateurs
 * de l'organisation sont prévenus (cloche + e-mail), une seule fois par échéance
 * (`reminder_sent_at`, réarmé quand la date change). Planifiée quotidiennement,
 * s'exécute hors contexte tenant.
 */
class RemindExpiringDocuments
{
    public function handle(?Carbon $today = null): int
    {
        $today = ($today ?? now())->startOfDay();
        $sent = 0;

        InstitutionalDocument::query()
            ->whereNotNull('expires_on')
            ->whereNull('reminder_sent_at')
            ->whereDate('expires_on', '>=', $today)
            ->chunkById(200, function (Collection $documents) use ($today, &$sent): void {
                foreach ($documents as $document) {
                    /** @var InstitutionalDocument $document */
                    if ($document->expires_on === null
                        || $document->expires_on->copy()->subDays($document->reminder_days_before)->gt($today)) {
                        continue;
                    }

                    $sent += $this->notify($document, $today);
                    $document->forceFill(['reminder_sent_at' => now()])->saveQuietly();
                }
            });

        return $sent;
    }

    private function notify(InstitutionalDocument $document, Carbon $today): int
    {
        $days = (int) $today->diffInDays($document->expires_on);
        $when = $days === 0 ? 'aujourd’hui' : 'dans '.$days.' jour'.($days > 1 ? 's' : '').' ('.$document->expires_on?->format('d/m/Y').')';
        $message = 'Le document « '.$document->title.' » expire '.$when.'. Pensez à le renouveler.';
        $url = $this->url($document);

        app(PermissionRegistrar::class)->setPermissionsTeamId($document->organization_id);

        $admins = User::query()
            ->where('organization_id', $document->organization_id)
            ->get()
            ->filter(fn (User $u): bool => $u->hasRole('admin'));

        foreach ($admins as $user) {
            FilamentNotification::make()
                ->warning()
                ->title('Document à renouveler')
                ->body($message)
                ->sendToDatabase($user);

            if (filled($user->email)) {
                $user->notify(new TaskMailNotice('Document à renouveler', $message, $url));
            }
        }

        return $admins->count();
    }

    private function url(InstitutionalDocument $document): ?string
    {
        try {
            $organization = Organization::find($document->organization_id);

            return $organization instanceof Organization
                ? InstitutionalDocumentResource::getUrl('view', ['record' => $document], panel: 'app', tenant: $organization)
                : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
