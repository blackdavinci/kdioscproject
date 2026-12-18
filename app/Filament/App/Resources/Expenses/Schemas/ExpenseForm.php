<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\Expenses\Schemas;

use App\Filament\App\Resources\Expenses\ExpenseResource;
use App\Filament\Support\MoneyField;
use App\Models\Activity;
use App\Models\BudgetLine;
use App\Models\Project;
use App\Models\User;
use App\Support\Conversion;
use App\Support\Money;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class ExpenseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->columnSpanFull()
                ->description('La dépense part en validation : une autre personne que vous (chef de projet ou responsable financier) la valide avant qu’elle compte dans le budget.')
                ->schema([
                    Fieldset::make('Rattachement')
                        ->columns(2)
                        ->schema([
                            Select::make('project_id')
                                ->label('Projet')
                                ->options(fn (): array => self::projectOptions())
                                ->searchable()
                                ->required()
                                ->live(),
                            Select::make('budget_line_id')
                                ->label('Ligne budgétaire')
                                ->options(fn (Get $get): array => blank($get('project_id')) ? [] : BudgetLine::query()->where('project_id', $get('project_id'))->orderBy('label')->pluck('label', 'id')->all())
                                ->searchable()
                                ->required(),
                            Select::make('activity_id')
                                ->label('Activité (optionnel)')
                                ->options(fn (Get $get): array => blank($get('project_id')) ? [] : Activity::query()->where('project_id', $get('project_id'))->orderBy('planned_start')->pluck('title', 'id')->all())
                                ->searchable(),
                        ]),

                    Fieldset::make('La dépense')
                        ->columns(2)
                        ->schema([
                            TextInput::make('label')
                                ->label('Objet de la dépense')
                                ->placeholder('Ex. : Location de salle pour la formation de Kankan')
                                ->required()
                                ->maxLength(255)
                                ->columnSpanFull(),
                            Select::make('original_currency')
                                ->label('Devise payée')
                                ->options(Money::CURRENCIES)
                                ->default(fn (): string => Filament::getTenant()?->getAttribute('currency') ?: 'GNF')
                                ->live()
                                ->required(),
                            MoneyField::make('original_amount', 'Montant', fn (Get $get): string => (string) ($get('original_currency') ?: 'GNF'))
                                ->required(),
                            DatePicker::make('spent_on')
                                ->label('Date de la dépense')
                                ->native(false)
                                ->default(now())
                                ->live()
                                ->required(),
                            ...self::rateFields(),
                            SpatieMediaLibraryFileUpload::make('justificatif')
                                ->label('Justificatif')
                                ->collection('justificatif')
                                ->acceptedFileTypes(['image/jpeg', 'image/png', 'application/pdf'])
                                ->maxSize(10240)
                                ->required()
                                ->helperText('Facture, reçu ou devis. Obligatoire pour que la dépense puisse être validée.')
                                ->columnSpanFull(),
                        ]),
                ]),
        ]);
    }

    /**
     * Projets proposés : tous pour l'admin et le financier, sinon ceux dont la
     * personne est membre (CDC v2.5 §6.6 : « membre affecté au projet »).
     *
     * @return array<string, string>
     */
    private static function projectOptions(): array
    {
        $user = Filament::auth()->user();

        return Project::query()
            ->when(! ExpenseResource::seesAllExpenses(), fn ($q) => $q->whereHas('members', fn ($m) => $m->where('user_id', $user instanceof User ? $user->id : null)))
            ->orderBy('title')
            ->pluck('title', 'id')
            ->all();
    }

    /**
     * Taux de conversion vers la devise du projet, quand la dépense est payée
     * dans une autre devise (RM-09). Le taux trouvé est proposé ; on peut en
     * saisir un autre, qui sera alors figé comme « taux saisi ».
     *
     * @return array<int, TextEntry|TextInput>
     */
    public static function rateFields(string $currencyField = 'original_currency', string $dateField = 'spent_on'): array
    {
        $project = fn (Get $get): ?Project => filled($get('project_id')) ? Project::query()->whereKey($get('project_id'))->first() : null;
        $differs = fn (Get $get): bool => ($p = $project($get)) instanceof Project && filled($get($currencyField)) && $get($currencyField) !== $p->currency;

        return [
            TextEntry::make('rate_found')
                ->label('Taux de conversion')
                ->visible($differs)
                ->state(function (Get $get) use ($project, $currencyField, $dateField): string {
                    $p = $project($get);

                    if (! $p instanceof Project) {
                        return '—';
                    }

                    return Conversion::suggestion($p, (string) $get($currencyField), $get($dateField) ?: now())
                        ?? 'Aucun taux trouvé pour cette date : saisissez-le ci-contre.';
                })
                ->helperText(fn (Get $get): string => 'Le budget du projet est en '.$project($get)?->currency.'. Le taux est figé sur la dépense.'),
            TextInput::make('manual_rate')
                ->label(fn (Get $get): string => 'Autre taux : 1 '.$project($get)?->currency.' = combien de '.$get($currencyField).' ?')
                ->helperText('Laisser vide pour utiliser le taux trouvé.')
                ->numeric()
                ->minValue(0.000001)
                ->visible($differs)
                ->dehydrated(),
        ];
    }
}
