<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\Advances\Support;

use App\Actions\Advances\AdvanceWorkflow;
use App\Enums\ExpensePaymentMethod;
use App\Models\Activity;
use App\Models\Advance;
use App\Models\BudgetLine;
use App\Models\User;
use App\Support\PrivateMedia;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/**
 * Boutons de la fiche d'une avance. Les règles sont dans AdvanceWorkflow.
 */
final class AdvanceActions
{
    /** @return list<Action> */
    public static function all(): array
    {
        return [self::validate(), self::reject(), self::disburse(), self::justify(), self::refund(), self::close()];
    }

    public static function validate(): Action
    {
        return Action::make('validateAdvance')
            ->label('Valider')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->visible(fn (Advance $record): bool => self::can(fn (User $u): bool => AdvanceWorkflow::canDecide($u, $record)))
            ->requiresConfirmation()
            ->modalHeading('Valider cette avance ?')
            ->modalSubmitActionLabel('Valider')
            ->action(function (Advance $record): void {
                AdvanceWorkflow::validate($record, self::user());
                self::done($record, 'Avance validée');
            });
    }

    public static function reject(): Action
    {
        return Action::make('rejectAdvance')
            ->label('Refuser')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->visible(fn (Advance $record): bool => self::can(fn (User $u): bool => AdvanceWorkflow::canDecide($u, $record)))
            ->modalHeading('Refuser cette avance')
            ->modalSubmitActionLabel('Refuser')
            ->schema([
                Textarea::make('reason')->label('Motif du refus')->helperText('Le demandeur le verra.')->required()->rows(3),
            ])
            ->action(function (Advance $record, array $data): void {
                AdvanceWorkflow::reject($record, self::user(), (string) $data['reason']);
                self::done($record, 'Avance refusée');
            });
    }

    public static function disburse(): Action
    {
        return Action::make('disburseAdvance')
            ->label('Constater le versement')
            ->icon(Heroicon::OutlinedBanknotes)
            ->color('primary')
            ->visible(fn (Advance $record): bool => self::can(fn (User $u): bool => AdvanceWorkflow::canDisburse($u, $record)))
            ->modalHeading('Constater le versement de l’avance')
            ->modalDescription('L’argent est remis en dehors de KDI OSC : notez ici ce qui a été versé. Une avance versée n’est pas une dépense.')
            ->modalSubmitActionLabel('Enregistrer le versement')
            ->fillForm(fn (Advance $record): array => [
                'amount_gnf' => $record->amount_requested_gnf,
                'disbursed_on' => now()->toDateString(),
                'method' => ExpensePaymentMethod::Especes->value,
            ])
            ->schema([
                TextInput::make('amount_gnf')->label('Montant versé (GNF)')->numeric()->minValue(1)
                    ->maxValue(fn (Advance $record): int => $record->amount_requested_gnf)->required(),
                DatePicker::make('disbursed_on')->label('Date du versement')->native(false)->maxDate(now())->required(),
                Select::make('method')->label('Mode')->options(ExpensePaymentMethod::class)->required(),
                TextInput::make('reference')->label('Référence')->placeholder('N° de chèque, de virement ou de transaction')->maxLength(255),
            ])
            ->action(function (Advance $record, array $data): void {
                AdvanceWorkflow::disburse($record, self::user(), (int) $data['amount_gnf'], (string) $data['disbursed_on'], $data['method'], $data['reference'] ?? null);
                self::done($record, 'Versement enregistré');
            });
    }

    public static function justify(): Action
    {
        return Action::make('justifyAdvance')
            ->label('Présenter une dépense')
            ->icon(Heroicon::OutlinedDocumentPlus)
            ->color('primary')
            ->visible(fn (Advance $record): bool => self::can(fn (User $u): bool => AdvanceWorkflow::canJustify($u, $record)))
            ->modalHeading('Justifier l’avance par une dépense')
            ->modalDescription(fn (Advance $record): string => 'Reste à justifier : '.AdvanceWorkflow::gnf($record->remainingToJustify()).'. Le responsable financier acceptera la dépense ; elle sera alors réglée par l’avance.')
            ->modalSubmitActionLabel('Envoyer la justification')
            ->fillForm(['spent_on' => now()->toDateString()])
            ->schema([
                TextInput::make('label')->label('Objet de la dépense')->required()->maxLength(255),
                TextInput::make('amount_gnf')->label('Montant (GNF)')->numeric()->minValue(1)->required(),
                DatePicker::make('spent_on')->label('Date de la dépense')->native(false)->maxDate(now())->required(),
                Select::make('budget_line_id')->label('Ligne budgétaire')
                    ->options(fn (Advance $record): array => BudgetLine::query()->where('project_id', $record->project_id)->orderBy('label')->pluck('label', 'id')->all())
                    ->searchable()
                    ->required(),
                Select::make('activity_id')->label('Activité (optionnel)')
                    ->options(fn (Advance $record): array => Activity::query()->where('project_id', $record->project_id)->orderBy('planned_start')->pluck('title', 'id')->all())
                    ->searchable(),
                FileUpload::make('justificatif')
                    ->label('Justificatif')
                    ->helperText('Facture ou reçu.')
                    ->disk(PrivateMedia::DISK)
                    ->directory('tmp/justificatifs')
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'application/pdf'])
                    ->maxSize(10240)
                    ->required(),
            ])
            ->action(function (Advance $record, array $data): void {
                $expense = AdvanceWorkflow::submitJustification($record, self::user(), $data);
                $expense->addMediaFromDisk((string) $data['justificatif'], PrivateMedia::DISK)->toMediaCollection('justificatif');
                self::done($record, 'Justification envoyée');
            });
    }

    public static function refund(): Action
    {
        return Action::make('refundAdvance')
            ->label('Enregistrer un remboursement')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('gray')
            ->visible(fn (Advance $record): bool => self::can(fn (User $u): bool => AdvanceWorkflow::canRefund($u, $record)))
            ->modalHeading('Remboursement du reliquat')
            ->modalDescription('L’agent rend la part de l’avance qu’il n’a pas dépensée.')
            ->modalSubmitActionLabel('Enregistrer')
            ->fillForm(fn (Advance $record): array => [
                'amount_gnf' => max(0, $record->remainingToJustify() - $record->pendingJustificationsAmount()),
                'refunded_on' => now()->toDateString(),
            ])
            ->schema([
                TextInput::make('amount_gnf')->label('Montant remboursé (GNF)')->numeric()->minValue(1)
                    ->maxValue(fn (Advance $record): int => $record->remainingToJustify())->required(),
                DatePicker::make('refunded_on')->label('Date')->native(false)->maxDate(now())->required(),
                TextInput::make('reference')->label('Référence')->maxLength(255),
            ])
            ->action(function (Advance $record, array $data): void {
                AdvanceWorkflow::refund($record, self::user(), (int) $data['amount_gnf'], (string) $data['refunded_on'], $data['reference'] ?? null);
                self::done($record, 'Remboursement enregistré');
            });
    }

    public static function close(): Action
    {
        return Action::make('closeAdvance')
            ->label('Clôturer')
            ->icon(Heroicon::OutlinedLockClosed)
            ->color('success')
            ->visible(fn (Advance $record): bool => self::can(fn (User $u): bool => AdvanceWorkflow::whyCannotClose($u, $record) === null))
            ->requiresConfirmation()
            ->modalHeading('Clôturer cette avance ?')
            ->modalDescription('Tout est justifié ou remboursé. L’avance ne pourra plus être modifiée.')
            ->modalSubmitActionLabel('Clôturer')
            ->action(function (Advance $record): void {
                AdvanceWorkflow::close($record, self::user());
                self::done($record, 'Avance clôturée');
            });
    }

    /** @param  callable(User): bool  $check */
    private static function can(callable $check): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && $check($user);
    }

    private static function user(): User
    {
        $user = Filament::auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }

    private static function done(Advance $record, string $title): void
    {
        $record->refresh();
        Notification::make()->success()->title($title)->send();
    }
}
