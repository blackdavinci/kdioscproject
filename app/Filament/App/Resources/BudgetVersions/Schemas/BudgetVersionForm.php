<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\BudgetVersions\Schemas;

use App\Actions\Budget\BudgetVersionWorkflow;
use App\Filament\Support\MoneyField;
use App\Models\BudgetCategory;
use App\Models\BudgetVersion;
use App\Models\BudgetVersionLine;
use App\Models\Donor;
use App\Models\Project;
use App\Models\ProjectDonor;
use App\Models\User;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class BudgetVersionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->columnSpanFull()
                ->schema([
                    Fieldset::make('La version')
                        ->columns(1)
                        ->schema([
                            Select::make('project_id')
                                ->label('Projet')
                                ->options(fn (): array => self::preparableProjects())
                                ->searchable()
                                ->required()
                                ->visibleOn('create')
                                ->helperText('Les lignes en vigueur du projet sont recopiées : vous changerez ensuite les montants et ajouterez des lignes.'),
                            Textarea::make('reason')
                                ->label('Motif')
                                ->placeholder('Ex. : avenant n° 1 du 15/03/2027, réaffectation vers la formation')
                                ->rows(2),
                        ]),

                    Hidden::make('currency')
                        ->dehydrated(false)
                        ->formatStateUsing(fn (?BudgetVersion $record): string => $record?->currency() ?? 'GNF'),
                    Hidden::make('project_ref')
                        ->dehydrated(false)
                        ->formatStateUsing(fn (?BudgetVersion $record): ?string => $record?->project_id),

                    Fieldset::make('Lignes du budget')
                        ->visibleOn('edit')
                        ->schema([
                            Repeater::make('lines')
                                ->hiddenLabel()
                                ->relationship('lines')
                                ->columnSpanFull()
                                ->table([
                                    TableColumn::make('Libellé')->markAsRequired(),
                                    TableColumn::make('Rubrique'),
                                    TableColumn::make('Financement'),
                                    TableColumn::make('En vigueur'),
                                    TableColumn::make('Nouveau montant')->markAsRequired(),
                                ])
                                ->schema([
                                    TextInput::make('label')->label('Libellé')->required()->maxLength(255),
                                    Select::make('budget_category_id')
                                        ->label('Rubrique')
                                        ->options(fn (): array => BudgetCategory::query()->orderBy('name')->pluck('name', 'id')->all())
                                        ->placeholder('—'),
                                    Select::make('donor_id')
                                        ->label('Financement')
                                        ->placeholder('Fonds propres')
                                        ->options(fn (Get $get): array => self::projectDonors($get('../../project_ref')))
                                        // Le financement d'une ligne existante ne change pas (RM-19).
                                        ->disabled(fn (?BudgetVersionLine $record): bool => $record?->budget_line_id !== null),
                                    TextInput::make('previous_display')
                                        ->label('En vigueur')
                                        ->disabled()
                                        ->dehydrated(false)
                                        ->formatStateUsing(fn (?BudgetVersionLine $record, Get $get): string => match (true) {
                                            $record?->previous_amount !== null => Money::format($record->previous_amount, (string) ($get('../../currency') ?: 'GNF'), false),
                                            $record?->budget_line_id !== null => '—',
                                            default => 'Nouvelle ligne',
                                        }),
                                    MoneyField::make('amount', 'Nouveau montant', fn (Get $get): string => (string) ($get('../../currency') ?: 'GNF'), positive: false)
                                        ->required(),
                                ])
                                ->mutateRelationshipDataBeforeCreateUsing(fn (array $data, BudgetVersion $record): array => [
                                    ...$data,
                                    'organization_id' => $record->organization_id,
                                ])
                                ->deleteAction(fn (Action $action) => $action->hidden(
                                    fn (array $arguments, Repeater $component): bool => $component->getCachedExistingRecords()->get($arguments['item'])?->getAttribute('budget_line_id') !== null,
                                ))
                                ->addActionLabel('Ajouter une ligne')
                                ->reorderable(false)
                                ->helperText('Une ligne existante ne se supprime pas : mettez son montant à zéro. Un montant ne peut pas descendre sous ce qui est déjà réalisé.'),
                        ]),
                ]),
        ]);
    }

    /** @return array<string, string> */
    private static function preparableProjects(): array
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            return [];
        }

        return Project::query()
            ->orderBy('title')
            ->get()
            ->filter(fn (Project $p): bool => BudgetVersionWorkflow::canPrepare($user, $p) && BudgetVersionWorkflow::openVersion($p) === null)
            ->mapWithKeys(fn (Project $p): array => [$p->id => $p->title])
            ->all();
    }

    /** @return array<string, string> */
    private static function projectDonors(mixed $projectId): array
    {
        if (! is_string($projectId) || $projectId === '') {
            return [];
        }

        return Donor::query()
            ->whereIn('id', ProjectDonor::query()->where('project_id', $projectId)->select('donor_id'))
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }
}
