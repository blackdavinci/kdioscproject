<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\InstitutionalDocuments\Tables;

use App\Enums\InstitutionalDocumentType;
use App\Models\InstitutionalDocument;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class InstitutionalDocumentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label('Document')
                    ->description(fn (InstitutionalDocument $record): ?string => $record->reference)
                    ->searchable(['title', 'reference'])
                    ->sortable(),
                TextColumn::make('type')
                    ->label('Type')
                    ->badge(),
                TextColumn::make('expires_on')
                    ->label('Expire le')
                    ->date('d/m/Y')
                    ->placeholder('Sans échéance')
                    ->sortable(),
                TextColumn::make('state')
                    ->label('État')
                    ->badge()
                    ->getStateUsing(fn (InstitutionalDocument $record): string => $record->stateLabel())
                    ->color(fn (InstitutionalDocument $record): string => $record->stateColor()),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Type')
                    ->options(InstitutionalDocumentType::options()),
                SelectFilter::make('state')
                    ->label('État')
                    ->options([
                        'to_renew' => 'À renouveler (expiré ou bientôt)',
                    ])
                    ->query(fn (Builder $query, array $data): Builder => ($data['value'] ?? null) === 'to_renew'
                        ? $query->whereNotNull('expires_on')
                            ->whereRaw('expires_on - reminder_days_before <= CURRENT_DATE')
                        : $query),
            ])
            ->defaultSort(fn (Builder $query): Builder => $query->orderByRaw('expires_on IS NULL, expires_on'))
            ->emptyStateHeading('Aucun document pour l’instant')
            ->emptyStateDescription('Rangez ici vos statuts, votre agrément et vos attestations : KDI OSC vous préviendra avant leur expiration.')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
