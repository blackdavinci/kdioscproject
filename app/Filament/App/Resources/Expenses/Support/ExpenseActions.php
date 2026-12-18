<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\Expenses\Support;

use App\Actions\Expenses\ExpenseWorkflow;
use App\Enums\ExpensePaymentMethod;
use App\Models\Expense;
use App\Models\User;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/**
 * Boutons du circuit d'une dépense : valider, refuser, constater un paiement.
 * Les règles elles-mêmes sont dans ExpenseWorkflow (vérifiées côté serveur).
 */
final class ExpenseActions
{
    public static function validate(): Action
    {
        return Action::make('validateExpense')
            ->label('Valider')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->visible(fn (Expense $record): bool => self::user() instanceof User && ExpenseWorkflow::canDecide(self::user(), $record))
            ->requiresConfirmation()
            ->modalHeading('Valider cette dépense ?')
            ->modalDescription(fn (Expense $record): string => 'Elle comptera dans le budget réalisé de la ligne « '.(string) $record->budgetLine?->getAttribute('label').' ».')
            ->modalSubmitActionLabel('Valider')
            ->action(function (Expense $record): void {
                ExpenseWorkflow::validate($record, self::requireUser());
                $record->refresh();
                Notification::make()->success()->title('Dépense validée')->send();
            });
    }

    public static function reject(): Action
    {
        return Action::make('rejectExpense')
            ->label('Refuser')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->visible(fn (Expense $record): bool => self::user() instanceof User && ExpenseWorkflow::canDecide(self::user(), $record))
            ->modalHeading('Refuser cette dépense')
            ->modalSubmitActionLabel('Refuser')
            ->schema([
                Textarea::make('reason')
                    ->label('Motif du refus')
                    ->helperText('Le demandeur le verra.')
                    ->required()
                    ->rows(3),
            ])
            ->action(function (Expense $record, array $data): void {
                ExpenseWorkflow::reject($record, self::requireUser(), (string) $data['reason']);
                $record->refresh();
                Notification::make()->success()->title('Dépense refusée')->send();
            });
    }

    public static function recordPayment(): Action
    {
        return Action::make('recordPayment')
            ->label('Constater un paiement')
            ->icon(Heroicon::OutlinedBanknotes)
            ->color('primary')
            ->visible(fn (Expense $record): bool => self::user() instanceof User && ExpenseWorkflow::canRecordPayment(self::user(), $record))
            ->modalHeading('Constater un paiement')
            ->modalDescription('Le paiement se fait en dehors de KDI OSC : notez ici ce qui a été réglé. Plusieurs paiements sont possibles.')
            ->modalSubmitActionLabel('Enregistrer le paiement')
            ->fillForm(fn (Expense $record): array => [
                'amount' => Money::toMajor($record->remainingToPayOriginal(), $record->original_currency),
                'paid_on' => now()->toDateString(),
                'method' => ExpensePaymentMethod::Virement->value,
            ])
            ->schema([
                TextInput::make('amount')
                    ->label(fn (Expense $record): string => 'Montant payé ('.$record->original_currency.')')
                    ->numeric()
                    ->step(fn (Expense $record): string => (string) Money::smallest($record->original_currency))
                    ->minValue(fn (Expense $record): float|int => Money::smallest($record->original_currency))
                    ->maxValue(fn (Expense $record): float|int => Money::toMajor($record->remainingToPayOriginal(), $record->original_currency))
                    ->helperText(fn (Expense $record): string => 'Reste à payer : '.$record->originalMoney($record->remainingToPayOriginal())
                        .($record->isConverted() ? '. Converti au taux figé de la dépense.' : ''))
                    ->required(),
                DatePicker::make('paid_on')
                    ->label('Date du paiement')
                    ->native(false)
                    ->maxDate(now())
                    ->required(),
                Select::make('method')
                    ->label('Mode')
                    ->options(ExpensePaymentMethod::class)
                    ->required(),
                TextInput::make('reference')
                    ->label('Référence')
                    ->placeholder('N° de chèque, de virement ou de transaction')
                    ->maxLength(255),
            ])
            ->action(function (Expense $record, array $data): void {
                ExpenseWorkflow::recordPayment(
                    $record,
                    self::requireUser(),
                    Money::toMinor($data['amount'], $record->original_currency),
                    (string) $data['paid_on'],
                    $data['method'],
                    $data['reference'] ?? null,
                );
                $record->refresh();
                Notification::make()->success()->title('Paiement enregistré')->send();
            });
    }

    private static function user(): ?User
    {
        $user = Filament::auth()->user();

        return $user instanceof User ? $user : null;
    }

    private static function requireUser(): User
    {
        $user = self::user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
