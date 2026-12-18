<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\Activities\Schemas;

use App\Enums\AgeBracket;
use App\Enums\DisaggregationPhase;
use App\Enums\Sex;
use App\Filament\App\Resources\Activities\Support\ActivityDisaggregation;
use App\Models\Activity;
use Filament\Infolists\Components\SpatieMediaLibraryImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Fiche de consultation d'une activité : ce qui était prévu, puis le compte rendu.
 */
class ActivityInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Ce qui est prévu')
                ->columnSpanFull()
                ->columns(3)
                ->schema([
                    TextEntry::make('title')->label('Activité')->weight('semibold')->columnSpan(2),
                    TextEntry::make('status')->label('Statut')->badge(),
                    TextEntry::make('project.title')->label('Projet')->placeholder('Activité de l’organisation'),
                    TextEntry::make('logframeNode.title')->label('Étape prévue dans le projet')->placeholder('—')
                        ->visible(fn (Activity $record): bool => ! $record->isInstitutional()),
                    TextEntry::make('annualObjectives')
                        ->label('Objectifs de l’année')
                        ->badge()
                        ->color('primary')
                        ->state(fn (Activity $record): array => $record->annualObjectives()->orderBy('position')->get()->map(fn ($o): string => $o->fullTitle())->all())
                        ->placeholder('Rattachée à aucun objectif annuel'),
                    TextEntry::make('period')
                        ->label('Quand ?')
                        ->state(fn (Activity $record): string => $record->planned_start->format('d/m/Y')
                            .($record->planned_end !== null && ! $record->planned_end->isSameDay($record->planned_start) ? ' → '.$record->planned_end->format('d/m/Y') : '')),
                    TextEntry::make('place')
                        ->label('Où ?')
                        ->state(fn (Activity $record): ?string => collect([$record->locality?->name, $record->geoUnit?->name])->filter()->implode(' · ') ?: null)
                        ->placeholder('—'),
                    TextEntry::make('responsible')
                        ->label('Qui s’en occupe ?')
                        ->state(fn (Activity $record): string => $record->responsibleName()),
                    TextEntry::make('planned_participants')
                        ->label('Participants prévus')
                        ->state(fn (Activity $record): string => self::participants($record, DisaggregationPhase::Planned)),
                    TextEntry::make('planned_resources')->label('Matériel et moyens prévus')->placeholder('—')->columnSpanFull(),
                ]),

            Section::make('Compte rendu')
                ->columnSpanFull()
                ->columns(3)
                ->visible(fn (Activity $record): bool => $record->isRealized())
                ->schema([
                    TextEntry::make('realized_at')->label('Date où l’activité a eu lieu')->date('d/m/Y')->placeholder('—'),
                    TextEntry::make('real_participants')
                        ->label('Participants réels')
                        ->state(fn (Activity $record): string => self::participants($record, DisaggregationPhase::Real))
                        ->columnSpan(2),
                    TextEntry::make('description')->label('Comment ça s’est passé ?')->placeholder('—')->columnSpanFull(),
                    TextEntry::make('difficulties')->label('Difficultés rencontrées')->placeholder('—')->columnSpanFull(),
                    TextEntry::make('corrective_measures')->label('Ce qui sera fait pour corriger')->placeholder('—')->columnSpanFull(),
                    SpatieMediaLibraryImageEntry::make('justificatifs')
                        ->label('Photos et preuves')
                        ->collection('justificatifs')
                        ->visibility('private')
                        ->placeholder('Aucune pièce jointe.')
                        ->columnSpanFull(),
                ]),
        ]);
    }

    private static function participants(Activity $activity, DisaggregationPhase $phase): string
    {
        $data = ActivityDisaggregation::load($activity, $phase);

        if ($data['total'] === 0 && $data['age'] === []) {
            return '—';
        }

        $parts = [];
        foreach ($data['sex'] as $key => $count) {
            $parts[] = (Sex::tryFrom((string) $key)?->label() ?? (string) $key).' : '.$count;
        }
        foreach ($data['age'] as $key => $count) {
            if ($count > 0) {
                $parts[] = (AgeBracket::tryFrom((string) $key)?->label() ?? (string) $key).' : '.$count;
            }
        }

        return $data['total'].' personne'.($data['total'] > 1 ? 's' : '').($parts !== [] ? ' ('.implode(', ', $parts).')' : '');
    }
}
