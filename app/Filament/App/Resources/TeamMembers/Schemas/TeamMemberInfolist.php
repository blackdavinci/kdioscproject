<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\TeamMembers\Schemas;

use App\Models\TeamMember;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Fiche d'un membre d'équipe. Lecture seule : la modification passe par « Mettre à jour ».
 */
class TeamMemberInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Le membre')->columnSpanFull()->columns(3)->schema([
                TextEntry::make('full_name')->label('Nom complet')->weight('semibold'),
                TextEntry::make('function')->label('Fonction')->placeholder('—'),
                TextEntry::make('phone')->label('Téléphone')->placeholder('—')->copyable(),
                TextEntry::make('locality.name')->label('Localité')->placeholder('—'),
                TextEntry::make('account')->label('Compte KDI OSC')->badge()->state(fn (TeamMember $record): string => $record->hasAccount() ? 'A un compte' : 'Sans compte')->color(fn (TeamMember $record): string => $record->hasAccount() ? 'success' : 'gray'),
                TextEntry::make('notes')->label('Notes')->placeholder('—')->columnSpanFull(),
            ]),
        ]);
    }
}
