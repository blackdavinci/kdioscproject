<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\AnnualPlans\Schemas;

use App\Enums\ActivityStatus;
use App\Models\Activity;
use App\Models\AnnualPlan;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Collection;

/**
 * Fiche du plan annuel : l'exercice, son état et l'avancement des activités.
 */
class AnnualPlanInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('L’exercice')
                ->columnSpanFull()
                ->columns(3)
                ->schema([
                    TextEntry::make('period')
                        ->label('Période')
                        ->state(fn (AnnualPlan $record): string => $record->starts_on->format('d/m/Y').' → '.$record->ends_on->format('d/m/Y')),
                    TextEntry::make('status')->label('État')->badge(),
                    TextEntry::make('validated')
                        ->label('Validé par')
                        ->state(fn (AnnualPlan $record): ?string => $record->isValidated()
                            ? trim(($record->validator?->getFilamentName() ?? '').' le '.$record->validated_at?->format('d/m/Y'))
                            : null)
                        ->placeholder('Pas encore validé'),
                    TextEntry::make('notes')->label('Orientations de l’année')->placeholder('—')->columnSpanFull(),
                ]),

            Section::make('Avancement des activités de l’exercice')
                ->columnSpanFull()
                ->columns(4)
                ->description('Toutes les activités de l’exercice : celles de l’organisation et celles des projets.')
                ->schema([
                    TextEntry::make('total')
                        ->label('Activités prévues')
                        ->state(fn (AnnualPlan $record): int => self::activities($record)->reject(fn (Activity $a): bool => $a->status === ActivityStatus::Annulee)->count()),
                    TextEntry::make('done')
                        ->label('Faites')
                        ->color('success')
                        ->state(fn (AnnualPlan $record): int => self::activities($record)->filter(fn (Activity $a): bool => $a->status === ActivityStatus::Realisee)->count()),
                    TextEntry::make('late')
                        ->label('En retard')
                        ->color(fn (int $state): ?string => $state > 0 ? 'danger' : null)
                        ->state(fn (AnnualPlan $record): int => self::activities($record)->filter(fn (Activity $a): bool => $a->isLate())->count()),
                    TextEntry::make('unlinked')
                        ->label('Sans objectif')
                        ->hintIcon('heroicon-o-question-mark-circle', tooltip: 'Activités de l’exercice rattachées à aucun objectif de ce plan.')
                        ->state(fn (AnnualPlan $record): int => self::activities($record)
                            ->reject(fn (Activity $a): bool => $a->status === ActivityStatus::Annulee)
                            ->filter(fn (Activity $a): bool => $a->annualObjectives->where('annual_plan_id', $record->id)->isEmpty())
                            ->count()),
                ]),
        ]);
    }

    /**
     * @return Collection<int, Activity>
     */
    private static function activities(AnnualPlan $plan): Collection
    {
        return $plan->activitiesQuery()->with('annualObjectives')->get();
    }
}
