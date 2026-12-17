<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\Partners\Schemas;

use App\Enums\PartnerType;
use App\Models\Donor;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class PartnerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->columnSpanFull()
                ->schema([
                    Fieldset::make('Le partenaire')
                        ->columns(2)
                        ->schema([
                            TextInput::make('name')
                                ->label('Nom')
                                ->required()
                                ->maxLength(255),
                            TextInput::make('sigle')
                                ->label('Sigle')
                                ->maxLength(50),
                            Select::make('type')
                                ->label('Type de partenaire')
                                ->options(PartnerType::options())
                                ->required()
                                ->live(),
                            Select::make('donor_id')
                                ->label('Bailleur du référentiel')
                                ->helperText('Facultatif : relie ce partenaire à un bailleur déjà connu.')
                                ->options(fn (): array => Donor::query()->orderBy('name')->pluck('name', 'id')->all())
                                ->searchable()
                                ->visible(fn (Get $get): bool => $get('type') === PartnerType::Bailleur->value
                                    || $get('type') === PartnerType::Bailleur),
                        ]),

                    Fieldset::make('Coordonnées')
                        ->columns(3)
                        ->schema([
                            TextInput::make('email')
                                ->label('E-mail')
                                ->email(),
                            TextInput::make('phone')
                                ->label('Téléphone')
                                ->tel(),
                            TextInput::make('website')
                                ->label('Site internet')
                                ->url(),
                        ]),

                    Repeater::make('contacts')
                        ->label('Personnes à contacter')
                        ->addActionLabel('Ajouter une personne')
                        ->defaultItems(0)
                        ->columns(4)
                        ->schema([
                            TextInput::make('name')->label('Nom')->required(),
                            TextInput::make('role')->label('Fonction'),
                            TextInput::make('email')->label('E-mail')->email(),
                            TextInput::make('phone')->label('Téléphone')->tel(),
                        ]),

                    Textarea::make('notes')
                        ->label('Notes')
                        ->rows(3),
                ]),
        ]);
    }
}
