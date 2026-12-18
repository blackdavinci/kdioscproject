<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\AnnualPlans\Schemas;

use App\Filament\App\Resources\AnnualPlans\AnnualPlanResource;
use App\Models\AnnualPlan;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class AnnualPlanForm
{
    public static function configure(Schema $schema): Schema
    {
        $fiscalStart = AnnualPlanResource::fiscalYearStart();
        $current = AnnualPlanResource::currentYear();

        return $schema->components([
            Section::make('Le plan de l’année')
                ->columnSpanFull()
                ->description('Le plan rassemble les objectifs de l’organisation pour un exercice. Les activités des projets et celles de l’organisation y contribuent.')
                ->schema([
                    Fieldset::make('Exercice')
                        ->columns(2)
                        ->schema([
                            Select::make('year')
                                ->label('Exercice')
                                ->hintIcon(Heroicon::OutlinedQuestionMarkCircle, tooltip: 'L’exercice suit le mois de début d’année fiscale réglé dans les paramètres de l’organisation.')
                                ->options(collect(range($current - 1, $current + 2))
                                    ->mapWithKeys(fn (int $y): array => [$y => AnnualPlan::labelFor($y, $fiscalStart)])
                                    ->all())
                                ->default($current)
                                ->required()
                                ->live()
                                ->afterStateUpdated(fn (Set $set, ?string $state) => $set('title', filled($state) ? 'Plan de travail — '.AnnualPlan::labelFor((int) $state, $fiscalStart) : null))
                                ->disabledOn('edit')
                                ->rule(fn (?AnnualPlan $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                                    $query = AnnualPlan::query()->where('year', (int) $value);
                                    if ($record instanceof AnnualPlan) {
                                        $query->whereKeyNot($record->getKey());
                                    }
                                    if ($query->exists()) {
                                        $fail('Un plan existe déjà pour cet exercice.');
                                    }
                                }),
                            TextInput::make('title')
                                ->label('Titre')
                                ->default('Plan de travail — '.AnnualPlan::labelFor($current, $fiscalStart))
                                ->required()
                                ->maxLength(255),
                        ]),
                    Textarea::make('notes')
                        ->label('Orientations de l’année')
                        ->placeholder('Ex. : priorité à la mobilisation des jeunes et au renforcement de l’équipe.')
                        ->rows(3)
                        ->columnSpanFull(),
                ]),
        ]);
    }
}
