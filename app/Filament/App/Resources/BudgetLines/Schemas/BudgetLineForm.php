<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\BudgetLines\Schemas;

use App\Filament\Support\MoneyField;
use App\Models\BudgetCategory;
use App\Models\BudgetLine;
use App\Models\Donor;
use App\Models\Project;
use App\Models\ProjectDonor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class BudgetLineForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->columnSpanFull()
                ->schema([
                    Fieldset::make('Rattachement')
                        ->columns(2)
                        ->schema([
                            Select::make('project_id')
                                ->label('Projet')
                                // Une fois le budget versionné, les lignes nouvelles passent par une révision (RM-12).
                                ->options(fn (?BudgetLine $record): array => Project::query()
                                    ->when($record === null, fn ($q) => $q->whereDoesntHave('budgetVersions'))
                                    ->orderBy('title')->pluck('title', 'id')->all())
                                ->helperText(fn (?BudgetLine $record): ?string => $record === null ? 'Les projets dont le budget est déjà versionné n’apparaissent pas : on y ajoute une ligne par une révision (Versions du budget).' : null)
                                ->disabledOn('edit')
                                ->searchable()
                                ->live()
                                ->required(),
                            Select::make('budget_category_id')
                                ->label('Rubrique')
                                ->options(fn (): array => BudgetCategory::query()->orderBy('name')->pluck('name', 'id')->all())
                                ->searchable()
                                ->createOptionForm([
                                    TextInput::make('name')->label('Nom de la rubrique')->required()->maxLength(255),
                                ])
                                ->createOptionUsing(fn (array $data): string => BudgetCategory::create(['name' => $data['name']])->getKey()),
                            Select::make('donor_id')
                                ->label('Financement')
                                ->placeholder('Fonds propres')
                                ->options(fn (Get $get): array => blank($get('project_id')) ? [] : Donor::query()
                                    ->whereIn('id', ProjectDonor::query()->where('project_id', $get('project_id'))->select('donor_id'))
                                    ->orderBy('name')->pluck('name', 'id')->all())
                                ->helperText('Une ligne relève d’un seul financement (RM-19). Les bailleurs proposés sont ceux du projet.')
                                ->disabled(fn (?BudgetLine $record): bool => self::versioned($record)),
                            TextInput::make('label')
                                ->label('Libellé de la ligne')
                                ->required()
                                ->maxLength(255)
                                ->columnSpanFull(),
                        ]),

                    Fieldset::make('Montant et seuil')
                        ->columns(2)
                        ->schema([
                            MoneyField::make('amount', 'Montant budgété', MoneyField::projectCurrency(), positive: false)
                                ->disabled(fn (?BudgetLine $record): bool => self::versioned($record))
                                ->helperText(fn (?BudgetLine $record): ?string => self::versioned($record) ? 'Montant approuvé : il se change par une révision du budget (Versions du budget).' : null)
                                ->required(),
                            TextInput::make('threshold_percent')
                                ->label('Seuil d’alerte (%)')
                                ->numeric()
                                ->minValue(1)
                                ->maxValue(100)
                                ->default(80)
                                ->required(),
                        ]),
                ]),
        ]);
    }

    private static function versioned(?BudgetLine $record): bool
    {
        return $record instanceof BudgetLine && ($record->project?->budgetIsVersioned() ?? false);
    }
}
