<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\Partners\Tables;

use App\Enums\PartnerType;
use App\Models\Partner;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PartnersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Partenaire')
                    ->description(fn (Partner $record): ?string => $record->sigle)
                    ->searchable(['name', 'sigle'])
                    ->sortable(),
                TextColumn::make('type')
                    ->label('Type')
                    ->badge(),
                TextColumn::make('email')
                    ->label('Contact')
                    ->description(fn (Partner $record): ?string => $record->phone)
                    ->placeholder('—'),
                TextColumn::make('agreements_count')
                    ->label('Conventions')
                    ->counts('agreements')
                    ->badge()
                    ->color('gray'),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Type')
                    ->options(PartnerType::options()),
            ])
            ->defaultSort('name')
            ->emptyStateHeading('Aucun partenaire pour l’instant')
            ->emptyStateDescription('Ajoutez vos bailleurs, partenaires techniques et administrations pour garder leurs contacts et conventions au même endroit.')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
