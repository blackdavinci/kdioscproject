<?php

declare(strict_types=1);

namespace App\Filament\App\Pages\Tenancy;

use App\Enums\LegalStatus;
use App\Models\GeoUnit;
use App\Models\Organization;
use App\Models\Sector;
use App\Models\User;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\SpatieMediaLibraryImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Pages\Tenancy\EditTenantProfile;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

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

    /** La page s'ouvre en lecture ; « Mettre à jour » bascule sur le formulaire. */
    public bool $isEditing = false;

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedSchema::make('infolist')->visible(fn (): bool => ! $this->isEditing),
            $this->getFormContentComponent()->visible(fn (): bool => $this->isEditing),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('edit')
                ->label('Mettre à jour')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->visible(fn (): bool => ! $this->isEditing)
                ->action(function (): void {
                    $this->fillForm();
                    $this->isEditing = true;
                }),
        ];
    }

    protected function getFormActions(): array
    {
        return [
            $this->getSaveFormAction(),
            Action::make('cancel')
                ->label('Annuler')
                ->color('gray')
                ->action(function (): void {
                    $this->fillForm();
                    $this->isEditing = false;
                }),
        ];
    }

    protected function afterSave(): void
    {
        $this->isEditing = false;
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->record($this->tenant)
            ->components([
                Section::make('Identité')
                    ->columns(3)
                    ->schema([
                        SpatieMediaLibraryImageEntry::make('logo')
                            ->label('Logo')
                            ->collection('logo')
                            ->imageHeight(56)
                            ->placeholder('Aucun logo'),
                        TextEntry::make('name')->label('Nom d’usage')->weight('semibold'),
                        TextEntry::make('legal_name')->label('Nom officiel')->placeholder('—'),
                        TextEntry::make('sigle')->label('Sigle')->placeholder('—'),
                        TextEntry::make('legal_status')->label('Statut juridique')->placeholder('—'),
                        TextEntry::make('approval_number')
                            ->label('Agrément')
                            ->state(fn (Organization $record): ?string => $record->approval_number === null ? null
                                : $record->approval_number.($record->approval_date !== null ? ' du '.Carbon::parse($record->approval_date)->format('d/m/Y') : ''))
                            ->placeholder('—'),
                        TextEntry::make('founded_on')->label('Date de création')->date('d/m/Y')->placeholder('—'),
                    ]),

                Section::make('Coordonnées')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('headquarters')->label('Siège')->placeholder('—'),
                        TextEntry::make('contacts.email')->label('E-mail de contact')->placeholder('—')->copyable(),
                        TextEntry::make('contacts.phone')->label('Téléphone de contact')->placeholder('—')->copyable(),
                        TextEntry::make('contacts.website')->label('Site internet')->placeholder('—')
                            ->url(fn (?string $state): ?string => $state, shouldOpenInNewTab: true),
                    ]),

                Section::make('Mission et zones d’intervention')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('mission')->label('Mission')->placeholder('—')->columnSpanFull(),
                        TextEntry::make('vision')->label('Vision')->placeholder('—')->columnSpanFull(),
                        TextEntry::make('domains')
                            ->label('Domaines d’intervention')
                            ->badge()
                            ->state(fn (Organization $record): array => Sector::query()->whereIn('id', $record->sector_ids ?? [])->orderBy('name')->pluck('name')->all())
                            ->placeholder('—'),
                        TextEntry::make('areas')
                            ->label('Zones d’intervention')
                            ->badge()
                            ->color('gray')
                            ->state(fn (Organization $record): array => GeoUnit::query()->whereIn('id', $record->intervention_area_ids ?? [])->orderBy('name')->pluck('name')->all())
                            ->placeholder('—'),
                    ]),

                Section::make('Adresse en ligne')
                    ->schema([
                        TextEntry::make('subdomain')
                            ->label('Sous-domaine dédié')
                            ->state(fn (Organization $record): ?string => $record->subdomainUrl()),
                    ]),

                Section::make('Exercice et devise')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('currency')->label('Devise de référence'),
                        TextEntry::make('fiscal_year_start')
                            ->label('Début de l’année fiscale')
                            ->formatStateUsing(fn (int $state): string => ucfirst(Carbon::createFromDate(2000, $state, 1)->translatedFormat('F'))),
                        TextEntry::make('settings.finance.validation_threshold')
                            ->label('Seuil de validation des dépenses')
                            ->formatStateUsing(fn ($state, Organization $record): string => is_numeric($state) && (float) $state > 0 ? Money::format(Money::toMinor($state, $record->currency ?: 'GNF'), $record->currency ?: 'GNF').' : au-delà, la direction valide' : 'Aucun')
                            ->placeholder('Aucun : le chef de projet ou le responsable financier valide toutes les dépenses'),
                        TextEntry::make('settings.finance.advance_justification_days')
                            ->label('Délai pour justifier une avance')
                            ->formatStateUsing(fn ($state): string => (is_numeric($state) ? (int) $state : 30).' jours après le versement')
                            ->placeholder('30 jours après le versement'),
                    ]),

                Section::make('Notifications')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('settings.notifications.from_name')->label('Nom d’expéditeur affiché')->placeholder('Le nom de l’organisation'),
                        TextEntry::make('settings.notifications.reply_to')->label('Adresse de réponse')->placeholder('—'),
                        TextEntry::make('sms')
                            ->label('SMS')
                            ->state(fn (Organization $record): string => data_get($record->settings, 'notifications.sms_enabled')
                                ? 'Activés'.(filled(data_get($record->settings, 'notifications.sms_monthly_quota')) ? ' · quota '.data_get($record->settings, 'notifications.sms_monthly_quota').' / mois' : '')
                                : 'Désactivés'),
                    ]),
            ]);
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
                    TextInput::make('settings.finance.validation_threshold')
                        ->label('Seuil de validation des dépenses (devise de l’organisation)')
                        ->helperText('Au-delà de ce montant, seule la direction peut valider une dépense. Laisser vide : pas de seuil.')
                        ->numeric()
                        ->minValue(1),
                    TextInput::make('settings.finance.advance_justification_days')
                        ->label('Délai pour justifier une avance (jours)')
                        ->helperText('Passé ce délai après le versement, l’agent et le responsable financier sont relancés. Par défaut : 30 jours.')
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(365),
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
