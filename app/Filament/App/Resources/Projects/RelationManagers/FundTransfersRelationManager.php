<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\Projects\RelationManagers;

use App\Actions\Advances\AdvanceWorkflow;
use App\Filament\Support\MoneyField;
use App\Models\Donor;
use App\Models\FundTransfer;
use App\Models\Project;
use App\Models\User;
use App\Support\Money;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Fonds reçus du bailleur. Chaque transfert donne le « taux du transfert
 * reçu », méthode de conversion par défaut (CDC v2.5 §6.6).
 */
class FundTransfersRelationManager extends RelationManager
{
    protected static string $relationship = 'fundTransfers';

    protected static ?string $title = 'Fonds reçus';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && ! $user->hasRole('bailleur');
    }

    public function isReadOnly(): bool
    {
        $user = Filament::auth()->user();

        return ! ($user instanceof User && AdvanceWorkflow::isFinance($user));
    }

    private function projectCurrency(): string
    {
        $owner = $this->getOwnerRecord();

        return $owner instanceof Project ? $owner->currency : 'GNF';
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            DatePicker::make('received_on')->label('Reçu le')->native(false)->maxDate(now())->default(now())->required(),
            Select::make('donor_id')->label('Bailleur')
                ->options(fn (): array => Donor::query()->orderBy('name')->pluck('name', 'id')->all())
                ->searchable(),
            MoneyField::make('amount', 'Montant envoyé par le bailleur', fn (): string => $this->projectCurrency())
                ->required(),
            Select::make('local_currency')->label('Devise créditée sur le compte')
                ->options(Money::CURRENCIES)
                ->default(fn (): string => Filament::getTenant()?->getAttribute('currency') ?: 'GNF')
                ->live()
                ->required(),
            MoneyField::make('local_amount', 'Montant crédité', fn (Get $get): string => (string) ($get('local_currency') ?: 'GNF'))
                ->helperText('Ce que la banque a réellement crédité, frais déduits : c’est ce qui donne le taux.')
                ->required(),
            TextInput::make('reference')->label('Référence')->placeholder('Avis de crédit, n° de virement')->maxLength(255),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('reference')
            ->defaultSort('received_on', 'desc')
            ->columns([
                TextColumn::make('received_on')->label('Reçu le')->date('d/m/Y'),
                TextColumn::make('donor.name')->label('Bailleur')->placeholder('—'),
                TextColumn::make('amount')->label('Envoyé')
                    ->formatStateUsing(fn (int $state): string => Money::format($state, $this->projectCurrency())),
                TextColumn::make('local_amount')->label('Crédité')
                    ->formatStateUsing(fn (int $state, FundTransfer $record): string => Money::format($state, $record->local_currency)),
                TextColumn::make('rate')->label('Taux obtenu')
                    ->state(fn (FundTransfer $record): string => ($rate = $record->rate($this->projectCurrency())) === null
                        ? '—'
                        : Money::describeRate($rate, $record->local_currency, $this->projectCurrency())),
                TextColumn::make('reference')->label('Référence')->placeholder('—'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Enregistrer des fonds reçus')
                    ->mutateDataUsing(fn (array $data): array => [...$data, 'recorded_by' => Filament::auth()->id()]),
            ])
            ->recordActions([
                DeleteAction::make(),
            ]);
    }
}
