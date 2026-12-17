<?php

declare(strict_types=1);

namespace App\Filament\App\Pages\Tenancy;

use App\Enums\LegalStatus;
use App\Models\GeoUnit;
use App\Models\Sector;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\Tenancy\EditTenantProfile;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;

/**
 * Paramètres de l'organisation (§5-1) et fiche institutionnelle (CDC v2.5 §6.1) :
 * identité, coordonnées, mission et zones, sous-domaine, exercice/devise et
 * préférences de notification. Édite l'organisation courante (tenant). Réservé à l'admin.
 */
class EditOrganizationProfile extends EditTenantProfile
{
    public static function getLabel(): string
    {
        return 'Paramètres de l’organisation';
    }

    public static function canView(Model $tenant): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && $user->hasRole('admin');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identité')
                ->description('Les informations officielles de votre organisation.')
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->label('Nom d’usage')
                        ->helperText('Le nom affiché partout dans KDI OSC.')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('legal_name')
                        ->label('Nom officiel')
                        ->helperText('Tel qu’il figure dans vos statuts.')
                        ->maxLength(255),
                    TextInput::make('sigle')
                        ->label('Sigle')
                        ->maxLength(50),
                    Select::make('legal_status')
                        ->label('Statut juridique')
                        ->options(LegalStatus::options()),
                    TextInput::make('approval_number')
                        ->label('Numéro d’agrément')
                        ->maxLength(100),
                    DatePicker::make('approval_date')
                        ->label('Date de l’agrément')
                        ->native(false)
                        ->displayFormat('d/m/Y'),
                    DatePicker::make('founded_on')
                        ->label('Date de création')
                        ->native(false)
                        ->displayFormat('d/m/Y')
                        ->maxDate(now()),
                    SpatieMediaLibraryFileUpload::make('logo')
                        ->label('Logo')
                        ->collection('logo')
                        ->image()
                        ->imageEditor()
                        ->columnSpanFull(),
                ]),

            Section::make('Coordonnées')
                ->columns(2)
                ->schema([
                    TextInput::make('headquarters')
                        ->label('Siège')
                        ->placeholder('Ex. Quartier, commune, ville')
                        ->maxLength(255)
                        ->columnSpanFull(),
                    TextInput::make('contacts.email')
                        ->label('E-mail de contact')
                        ->email(),
                    TextInput::make('contacts.phone')
                        ->label('Téléphone de contact')
                        ->tel(),
                    TextInput::make('contacts.website')
                        ->label('Site internet')
                        ->url()
                        ->placeholder('https://'),
                ]),

            Section::make('Mission et zones d’intervention')
                ->columns(2)
                ->schema([
                    Textarea::make('mission')
                        ->label('Mission')
                        ->helperText('Ce que fait votre organisation, en une ou deux phrases.')
                        ->rows(3)
                        ->columnSpanFull(),
                    Textarea::make('vision')
                        ->label('Vision')
                        ->helperText('Le changement que vous voulez voir à long terme.')
                        ->rows(3)
                        ->columnSpanFull(),
                    Select::make('sector_ids')
                        ->label('Domaines d’intervention')
                        ->multiple()
                        ->options(fn (): array => Sector::query()->orderBy('name')->pluck('name', 'id')->all()),
                    Select::make('intervention_area_ids')
                        ->label('Zones d’intervention')
                        ->helperText('Régions ou préfectures où vous travaillez.')
                        ->multiple()
                        ->searchable()
                        ->options(fn (): array => [
                            'Régions' => GeoUnit::query()->where('level', 1)->orderBy('name')->pluck('name', 'id')->all(),
                            'Préfectures' => GeoUnit::query()->where('level', 2)->orderBy('name')->pluck('name', 'id')->all(),
                        ]),
                ]),

            Section::make('Adresse en ligne')
                ->schema([
                    TextInput::make('slug')
                        ->label('Sous-domaine dédié')
                        ->helperText('Adresse de votre espace : {sous-domaine}.'.(string) config('app.tenant_domain'))
                        ->prefix('https://')
                        ->suffix('.'.(string) config('app.tenant_domain'))
                        ->required()
                        ->alphaDash()
                        ->unique(table: 'organizations', column: 'slug', ignoreRecord: true),
                ]),

            Section::make('Exercice et devise')
                ->columns(2)
                ->schema([
                    TextInput::make('currency')
                        ->label('Devise de référence')
                        ->default('GNF')
                        ->required()
                        ->maxLength(3),
                    Select::make('fiscal_year_start')
                        ->label('Mois de début d’année fiscale')
                        ->options([
                            1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril',
                            5 => 'Mai', 6 => 'Juin', 7 => 'Juillet', 8 => 'Août',
                            9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre',
                        ])
                        ->default(1)
                        ->required(),
                ]),

            Section::make('Notifications')
                ->description('Modèle centralisé : les e-mails partent du compte plateforme au nom de votre organisation.')
                ->columns(2)
                ->schema([
                    TextInput::make('settings.notifications.from_name')
                        ->label('Nom d’expéditeur affiché')
                        ->placeholder('Par défaut : le nom de l’organisation'),
                    TextInput::make('settings.notifications.reply_to')
                        ->label('Adresse de réponse')
                        ->email(),
                    Toggle::make('settings.notifications.sms_enabled')
                        ->label('Activer les SMS'),
                    TextInput::make('settings.notifications.sms_monthly_quota')
                        ->label('Quota SMS mensuel')
                        ->numeric()
                        ->minValue(0),
                ]),
        ]);
    }
}
