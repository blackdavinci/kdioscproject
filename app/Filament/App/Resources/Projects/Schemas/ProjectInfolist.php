<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\Projects\Schemas;

use App\Models\Project;
use App\Support\Money;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Fiche de consultation d'un projet : lecture seule, modification via « Mettre à jour ».
 */
class ProjectInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identité')
                ->columnSpanFull()
                ->columns(4)
                ->schema([
                    TextEntry::make('title')->label('Titre du projet')->weight('semibold')->columnSpan(2),
                    TextEntry::make('code')->label('Code')->copyable(),
                    TextEntry::make('status')->label('Statut')->badge(),
                    TextEntry::make('start_date')->label('Début')->date('d/m/Y'),
                    TextEntry::make('end_date')->label('Fin')->date('d/m/Y'),
                    TextEntry::make('sectors.name')->label('Secteurs')->badge()->placeholder('—')->columnSpan(2),
                ]),

            Section::make('Description')
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('description')->label('Description')->placeholder('—'),
                    TextEntry::make('target_groups')->label('Groupes cibles')->placeholder('—'),
                ]),

            Section::make('Devise du budget')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    TextEntry::make('currency')->label('Devise du budget')
                        ->formatStateUsing(fn (string $state): string => Money::CURRENCIES[$state] ?? $state),
                    TextEntry::make('rate_method')->label('Conversion des autres devises'),
                ]),

            Section::make('Bailleurs et montants')
                ->columnSpanFull()
                ->schema([
                    RepeatableEntry::make('donors')
                        ->hiddenLabel()
                        ->placeholder('Aucun financement enregistré.')
                        ->columns(3)
                        ->schema([
                            TextEntry::make('donor.name')->label('Bailleur'),
                            TextEntry::make('amount_gnf')->label('Montant (GNF)')->numeric(thousandsSeparator: ' '),
                            TextEntry::make('amount_foreign')->label('Montant devise (informatif)')->numeric(thousandsSeparator: ' ')->placeholder('—'),
                        ]),
                    TextEntry::make('total_gnf')
                        ->label('Total')
                        ->weight('semibold')
                        ->state(fn (Project $record): string => number_format((int) $record->donors->sum('amount_gnf'), 0, ',', ' ').' GNF'),
                ]),
        ]);
    }
}
