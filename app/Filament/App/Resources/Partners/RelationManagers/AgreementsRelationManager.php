<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\Partners\RelationManagers;

use App\Filament\App\Support\OrganizationAccess;
use App\Models\PartnerAgreement;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Conventions signées avec le partenaire et leurs dates clés (CDC v2.5 §6.1).
 */
class AgreementsRelationManager extends RelationManager
{
    protected static string $relationship = 'agreements';

    protected static ?string $title = 'Conventions';

    protected static ?string $modelLabel = 'convention';

    public function isReadOnly(): bool
    {
        return ! OrganizationAccess::canManage();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('title')
                ->label('Intitulé de la convention')
                ->required()
                ->maxLength(255)
                ->columnSpanFull(),
            TextInput::make('reference')
                ->label('Référence')
                ->maxLength(100),
            DatePicker::make('signed_on')
                ->label('Signée le')
                ->native(false)
                ->displayFormat('d/m/Y'),
            DatePicker::make('starts_on')
                ->label('Début')
                ->native(false)
                ->displayFormat('d/m/Y'),
            DatePicker::make('ends_on')
                ->label('Fin')
                ->native(false)
                ->displayFormat('d/m/Y')
                ->afterOrEqual(fn (Get $get): ?string => filled($get('starts_on')) ? 'starts_on' : null),
            Textarea::make('notes')
                ->label('Notes')
                ->rows(2)
                ->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->columns([
                TextColumn::make('title')
                    ->label('Convention')
                    ->description(fn (PartnerAgreement $record): ?string => $record->reference),
                TextColumn::make('signed_on')
                    ->label('Signée le')
                    ->date('d/m/Y')
                    ->placeholder('—'),
                TextColumn::make('ends_on')
                    ->label('Période')
                    ->formatStateUsing(fn (PartnerAgreement $record): string => ($record->starts_on?->format('d/m/Y') ?? '…').' → '.($record->ends_on?->format('d/m/Y') ?? '…'))
                    ->placeholder('—'),
                TextColumn::make('state')
                    ->label('État')
                    ->badge()
                    ->getStateUsing(fn (PartnerAgreement $record): string => $record->isActive() ? 'En cours' : 'Hors période')
                    ->color(fn (PartnerAgreement $record): string => $record->isActive() ? 'success' : 'gray'),
            ])
            ->defaultSort('ends_on', 'desc')
            ->headerActions([
                CreateAction::make()->label('Ajouter une convention'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return OrganizationAccess::canView();
    }
}
