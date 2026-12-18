<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\Beneficiaries\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Fiche d'un bénéficiaire ; ses participations sont listées dessous. Lecture seule : la modification passe par « Mettre à jour ».
 */
class BeneficiaryInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Le bénéficiaire')->columnSpanFull()->columns(3)->schema([
                TextEntry::make('code')->label('Identifiant')->weight('semibold')->copyable(),
                TextEntry::make('full_name')->label('Nom complet')->placeholder('—'),
                TextEntry::make('contact')->label('Contact')->placeholder('—'),
                TextEntry::make('sex')->label('Sexe')->badge()->placeholder('—'),
                TextEntry::make('age_bracket')->label('Tranche d’âge')->badge()->color('gray')->placeholder('—'),
                TextEntry::make('birth_year')->label('Année de naissance')->placeholder('—'),
                TextEntry::make('locality.name')->label('Localité')->placeholder('—'),
                TextEntry::make('notes')->label('Notes')->placeholder('—')->columnSpanFull(),
            ]),
        ]);
    }
}
