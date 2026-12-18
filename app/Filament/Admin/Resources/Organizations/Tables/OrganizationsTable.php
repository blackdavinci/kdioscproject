<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\Organizations\Tables;

use App\Filament\Admin\Resources\Organizations\Actions\OrganizationStatusActions;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class OrganizationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Organisation')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('sigle')
                    ->label('Sigle')
                    ->toggleable(),
                TextColumn::make('status')
                    ->label('Statut')
                    ->badge(),
                TextColumn::make('users_count')
                    ->label('Utilisateurs')
                    ->counts('users')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('created_at')
                    ->label('Créée le')
                    ->date('d/m/Y')
                    ->sortable(),
            ])
            // Un clic sur la ligne ouvre la fiche ; la modification passe par « Mettre à jour ».
            ->recordActions(OrganizationStatusActions::make());
    }
}
