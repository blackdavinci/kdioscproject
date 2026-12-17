<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\InstitutionalDocuments\Schemas;

use App\Enums\InstitutionalDocumentType;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class InstitutionalDocumentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->columnSpanFull()
                ->schema([
                    Fieldset::make('Le document')
                        ->columns(2)
                        ->schema([
                            TextInput::make('title')
                                ->label('Intitulé')
                                ->placeholder('Ex. Agrément du ministère')
                                ->required()
                                ->maxLength(255),
                            Select::make('type')
                                ->label('Type de document')
                                ->options(InstitutionalDocumentType::options())
                                ->required(),
                            TextInput::make('reference')
                                ->label('Numéro ou référence')
                                ->maxLength(100),
                            DatePicker::make('issued_on')
                                ->label('Délivré le')
                                ->native(false)
                                ->displayFormat('d/m/Y'),
                        ]),

                    Fieldset::make('Validité')
                        ->columns(2)
                        ->schema([
                            DatePicker::make('expires_on')
                                ->label('Expire le')
                                ->helperText('Laissez vide si le document n’expire pas (statuts, par exemple).')
                                ->native(false)
                                ->displayFormat('d/m/Y')
                                ->afterOrEqual(fn (Get $get): ?string => filled($get('issued_on')) ? 'issued_on' : null)
                                ->live(),
                            TextInput::make('reminder_days_before')
                                ->label('Me prévenir combien de jours avant ?')
                                ->hintIcon(Heroicon::OutlinedQuestionMarkCircle, tooltip: 'Les administrateurs reçoivent un rappel dans la cloche et par e-mail, ce nombre de jours avant l’expiration.')
                                ->numeric()
                                ->minValue(1)
                                ->maxValue(365)
                                ->default(30)
                                ->required()
                                ->visible(fn (Get $get): bool => filled($get('expires_on'))),
                        ]),

                    SpatieMediaLibraryFileUpload::make('fichier')
                        ->label('Fichier (PDF ou photo)')
                        ->collection('fichier')
                        ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                        ->maxSize(10240)
                        ->downloadable()
                        ->openable(),

                    Textarea::make('notes')
                        ->label('Notes')
                        ->rows(2),
                ]),
        ]);
    }
}
