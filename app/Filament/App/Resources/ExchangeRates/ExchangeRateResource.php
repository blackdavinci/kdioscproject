<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\ExchangeRates;

use App\Actions\Advances\AdvanceWorkflow;
use App\Filament\App\Resources\ExchangeRates\Pages\ManageExchangeRates;
use App\Models\ExchangeRate;
use App\Models\User;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rules\Unique;
use UnitEnum;

/**
 * Taux mensuels de référence de l'organisation (CDC v2.5 §6.6). Un taux
 * n'est jamais modifié : il est déjà figé sur les opérations qui l'ont
 * utilisé ; pour corriger, on le supprime et on en saisit un autre.
 */
class ExchangeRateResource extends Resource
{
    protected static ?string $model = ExchangeRate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static ?string $modelLabel = 'taux de référence';

    protected static ?string $pluralModelLabel = 'taux de référence';

    protected static ?string $navigationLabel = 'Taux de change';

    protected static ?string $breadcrumb = 'Taux de change';

    protected static string|UnitEnum|null $navigationGroup = 'Budget';

    protected static ?int $navigationSort = 5;

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && AdvanceWorkflow::isFinance($user);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            DatePicker::make('month')
                ->label('Mois')
                ->native(false)
                ->displayFormat('F Y')
                ->default(now()->startOfMonth())
                ->dehydrateStateUsing(fn ($state): string => Carbon::parse($state)->startOfMonth()->toDateString())
                ->required(),
            TextInput::make('source')
                ->label('Source')
                ->placeholder('Ex. : BCRG, cours indicatif')
                ->maxLength(255),
            Select::make('base_currency')
                ->label('Devise')
                ->options(Money::CURRENCIES)
                ->default('EUR')
                ->live()
                ->required(),
            Select::make('quote_currency')
                ->label('Exprimée en')
                ->options(Money::CURRENCIES)
                ->default(fn (): string => Filament::getTenant()?->getAttribute('currency') ?: 'GNF')
                ->different('base_currency')
                ->live()
                ->required()
                ->unique(
                    table: 'exchange_rates',
                    column: 'quote_currency',
                    modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule
                        ->where('organization_id', Filament::getTenant()?->getKey())
                        ->where('base_currency', $get('base_currency'))
                        ->where('month', Carbon::parse($get('month') ?? now())->startOfMonth()->toDateString()),
                ),
            TextInput::make('rate')
                ->label(fn (Get $get): string => 'Taux : 1 '.($get('base_currency') ?: '…').' = combien de '.($get('quote_currency') ?: '…').' ?')
                ->numeric()
                ->minValue(0.000001)
                ->required()
                ->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('month', 'desc')
            ->columns([
                TextColumn::make('month')->label('Mois')->formatStateUsing(fn (Carbon $state): string => ucfirst($state->translatedFormat('F Y')))->sortable(),
                TextColumn::make('pair')->label('Taux')
                    ->state(fn (ExchangeRate $record): string => '1 '.$record->base_currency.' = '
                        .rtrim(rtrim(number_format((float) $record->rate, 6, ',', ' '), '0'), ',').' '.$record->quote_currency),
                TextColumn::make('source')->label('Source')->placeholder('—'),
            ])
            ->recordActions([
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageExchangeRates::route('/'),
        ];
    }
}
