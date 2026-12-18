<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\AnnualPlans\RelationManagers;

use App\Filament\App\Support\OrganizationAccess;
use App\Models\AnnualObjective;
use App\Models\AnnualPlan;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Objectifs de l'année. Modifiables par l'admin tant que le plan n'est pas validé ;
 * leur code (O1, O2…) ne change pas quand on les réordonne.
 */
class ObjectivesRelationManager extends RelationManager
{
    protected static string $relationship = 'objectives';

    protected static ?string $title = 'Objectifs de l’année';

    protected static ?string $modelLabel = 'objectif';

    public function isReadOnly(): bool
    {
        $plan = $this->getOwnerRecord();

        return ! (OrganizationAccess::canManage() && $plan instanceof AnnualPlan && ! $plan->isValidated());
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('title')
                ->label('Objectif')
                ->placeholder('Ex. : Former 200 jeunes à la citoyenneté numérique')
                ->required()
                ->maxLength(255)
                ->columnSpanFull(),
            Textarea::make('description')
                ->label('Précisions')
                ->rows(2)
                ->columnSpanFull(),
            Select::make('responsible_user_id')
                ->label('Responsable')
                ->options(fn (): array => User::query()->get()
                    ->mapWithKeys(fn (User $u): array => [$u->id => $u->getFilamentName()])
                    ->sort()
                    ->all())
                ->searchable(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->reorderable('position', fn (): bool => ! $this->isReadOnly())
            ->defaultSort('position')
            ->columns([
                TextColumn::make('code')
                    ->label('Code')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('title')
                    ->label('Objectif')
                    ->wrap()
                    ->description(fn (AnnualObjective $record): ?string => $record->description),
                TextColumn::make('responsible')
                    ->label('Responsable')
                    ->state(fn (AnnualObjective $record): ?string => $record->responsible?->getFilamentName())
                    ->placeholder('—'),
                TextColumn::make('progress')
                    ->label('Activités faites')
                    ->badge()
                    ->state(function (AnnualObjective $record): string {
                        $p = $record->progress();

                        return $p['total'] === 0 ? 'Aucune activité' : "{$p['done']} / {$p['total']}".($p['late'] > 0 ? " · {$p['late']} en retard" : '');
                    })
                    ->color(function (AnnualObjective $record): string {
                        $p = $record->progress();

                        return match (true) {
                            $p['total'] === 0 => 'gray',
                            $p['late'] > 0 => 'danger',
                            $p['done'] === $p['total'] => 'success',
                            default => 'info',
                        };
                    }),
            ])
            ->emptyStateHeading('Aucun objectif')
            ->emptyStateDescription('Notez les trois à six grands objectifs de l’organisation pour l’année.')
            ->headerActions([
                CreateAction::make()->label('Ajouter un objectif'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
