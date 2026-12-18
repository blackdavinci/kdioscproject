<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Activity;
use App\Models\Project;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Portée du tableau de bord (RGD-01) : l'admin et le responsable S&E voient toute
 * l'organisation ; les autres rôles voient les projets de leur équipe.
 */
class DashboardScope
{
    /**
     * Identifiants des projets visibles par l'utilisateur courant.
     *
     * @return Collection<int, string>
     */
    public static function visibleProjectIds(): Collection
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            return collect();
        }

        $query = Project::query();

        if (! $user->hasAnyRole(['admin', 'responsable_se', 'responsable_financier'])) {
            $query->whereHas('members', fn (Builder $m): Builder => $m->where('user_id', $user->id));
        }

        return $query->pluck('id');
    }

    /**
     * Activités visibles sur l'accueil : celles des projets visibles et celles
     * de l'organisation (hors projet), que toute l'équipe voit.
     *
     * @return Builder<Activity>
     */
    public static function activities(): Builder
    {
        $projectIds = self::visibleProjectIds();

        return Activity::query()->where(fn (Builder $q): Builder => $q->whereIn('project_id', $projectIds)->orWhereNull('project_id'));
    }

    public static function seesWholeOrganization(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && $user->hasAnyRole(['admin', 'responsable_se', 'responsable_financier']);
    }
}
