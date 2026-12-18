<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\Expenses\Schemas;

use App\Filament\App\Resources\Expenses\ExpenseResource;
use App\Models\Activity;
use App\Models\BudgetLine;
use App\Models\Project;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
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
                            TextInput::make('amount_gnf')
                                ->label('Montant (GNF)')
                                ->numeric()
                                ->minValue(1)
                                ->required(),
                            DatePicker::make('spent_on')
                                ->label('Date de la dépense')
                                ->native(false)
                                ->default(now())
                                ->required(),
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
}
