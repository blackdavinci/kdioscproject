<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\CalendarEvents\Tables;

use App\Actions\Tasks\CreatePreparationTask;
use App\Enums\CalendarEventType;
use App\Filament\App\Support\OrganizationAccess;
use App\Models\CalendarEvent;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CalendarEventsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('starts_on')
                    ->label('Date')
                    ->date('d/m/Y')
                    ->description(fn (CalendarEvent $record): ?string => $record->ends_on !== null ? 'au '.$record->ends_on->format('d/m/Y') : null)
                    ->sortable(),
                TextColumn::make('title')
                    ->label('Événement')
                    ->description(fn (CalendarEvent $record): ?string => $record->location)
                    ->searchable(),
                TextColumn::make('type')
                    ->label('Type')
                    ->badge(),
                TextColumn::make('preparation_tasks_count')
                    ->label('Tâches de préparation')
                    ->counts('preparationTasks')
                    ->badge()
                    ->color('gray'),
            ])
            ->filters([
                TernaryFilter::make('upcoming')
                    ->label('Période')
                    ->placeholder('Tous les événements')
                    ->trueLabel('À venir')
                    ->falseLabel('Passés')
                    ->default(true)
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereDate('starts_on', '>=', now()->startOfDay()),
                        false: fn (Builder $query): Builder => $query->whereDate('starts_on', '<', now()->startOfDay()),
                        blank: fn (Builder $query): Builder => $query,
                    ),
                SelectFilter::make('type')
                    ->label('Type')
                    ->options(CalendarEventType::options()),
            ])
            ->defaultSort('starts_on')
            ->emptyStateHeading('Aucun événement à venir')
            ->emptyStateDescription('Notez vos assemblées générales, conseils et échéances pour ne rien oublier.')
            ->recordActions([
                Action::make('prepare')
                    ->label('Préparer')
                    ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                    ->visible(fn (CalendarEvent $record): bool => OrganizationAccess::canManage() && ! $record->isPast())
                    ->modalHeading('Créer une tâche de préparation')
                    ->modalDescription('La tâche apparaîtra dans « Tâches », avec une échéance avant l’événement.')
                    ->modalSubmitActionLabel('Créer la tâche')
                    ->fillForm(fn (CalendarEvent $record): array => [
                        'title' => 'Préparer : '.$record->title,
                        'days_before' => 7,
                    ])
                    ->schema([
                        TextInput::make('title')
                            ->label('Tâche')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('days_before')
                            ->label('Échéance : combien de jours avant l’événement ?')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(365)
                            ->required(),
                        Select::make('assignee_user_id')
                            ->label('Confier à')
                            ->options(fn (): array => User::query()->get()->mapWithKeys(fn (User $u): array => [$u->id => $u->getFilamentName()])->all())
                            ->searchable(),
                    ])
                    ->action(function (CalendarEvent $record, array $data): void {
                        (new CreatePreparationTask)->handle(
                            $record,
                            (string) $data['title'],
                            (int) $data['days_before'],
                            $data['assignee_user_id'] ?? null,
                        );

                        Notification::make()->success()->title('Tâche de préparation créée')->send();
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
