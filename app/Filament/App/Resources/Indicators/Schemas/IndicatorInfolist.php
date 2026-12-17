<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\Indicators\Schemas;

use App\Models\Indicator;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Carbon;

/**
 * Fiche de consultation d'un indicateur ; cibles et mesures sont listées dessous.
 */
class IndicatorInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Ce qu’on mesure')
                ->columnSpanFull()
                ->columns(4)
                ->schema([
                    TextEntry::make('label')->label('Nom de l’indicateur')->weight('semibold')->columnSpan(2),
                    TextEntry::make('code')->label('Code')->placeholder('—'),
                    TextEntry::make('unit')->label('Unité')->placeholder('—'),
                    TextEntry::make('project.title')->label('Projet'),
                    TextEntry::make('logframeNode.title')->label('Partie du projet mesurée')->placeholder('—'),
                    TextEntry::make('direction')->label('Le bon sens')->badge(),
                    TextEntry::make('baseline')
                        ->label('Valeur de départ')
                        ->state(fn (Indicator $record): string => $record->baseline_value === null
                            ? '—'
                            : rtrim(rtrim(number_format((float) $record->baseline_value, 2, ',', ' '), '0'), ',')
                                .($record->baseline_date !== null ? ' (au '.Carbon::parse($record->baseline_date)->format('d/m/Y').')' : '')),
                ]),

            Section::make('Fréquence et détail')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    TextEntry::make('period_type')->label('Fréquence de mesure')->badge(),
                    TextEntry::make('axes')
                        ->label('Détail demandé')
                        ->state(fn (Indicator $record): string => collect([
                            'sex' => 'femmes / hommes',
                            'age' => 'tranches d’âge',
                            'locality' => 'localités',
                        ])->filter(fn (string $label, string $axis): bool => $record->hasAxis($axis))->implode(', ') ?: 'Aucun'),
                ]),
        ]);
    }
}
