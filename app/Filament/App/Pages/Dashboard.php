<?php

declare(strict_types=1);

namespace App\Filament\App\Pages;

use App\Filament\App\Resources\Activities\ActivityResource;
use App\Models\Organization;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;

/**
 * Accueil de l'espace OSC (direction « Tableau clair ») : une bannière qui salue
 * l'utilisateur et nomme son organisation, l'action la plus fréquente à portée de
 * main, puis des cartes de synthèse sur trois colonnes.
 */
class Dashboard extends BaseDashboard
{
    protected static ?string $navigationLabel = 'Accueil';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    public function getTitle(): string|Htmlable
    {
        return 'Accueil';
    }

    public function getColumns(): int|array
    {
        return ['md' => 2, 'xl' => 3];
    }

    public function getHeader(): ?View
    {
        $user = Filament::auth()->user();
        $tenant = Filament::getTenant();

        return view('filament.app.dashboard-header', [
            'firstName' => $user instanceof User ? (string) Str::of($user->getFilamentName())->explode(' ')->first() : '',
            'organization' => $tenant instanceof Organization ? $tenant->name : '',
            'today' => now()->translatedFormat('l j F Y'),
            'createUrl' => ActivityResource::canCreate() ? ActivityResource::getUrl('create') : null,
        ]);
    }
}
