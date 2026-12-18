<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\Advances\Schemas;

use App\Enums\AdvanceStatus;
use App\Filament\App\Resources\Expenses\ExpenseResource;
use App\Models\Advance;
use App\Models\Expense;
use App\Support\Money;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AdvanceInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('L’avance')
                ->columnSpanFull()
                ->columns(4)
                ->schema([
                    TextEntry::make('purpose')->label('Objet')->weight('semibold')->columnSpan(2),
                    TextEntry::make('status')->label('État')->badge(),
                    TextEntry::make('amount_requested')->label('Montant demandé')->weight('semibold')
                        ->formatStateUsing(fn (int $state, Advance $record): string => $record->money($state)),
                    TextEntry::make('project.title')->label('Projet')->columnSpan(2),
                    TextEntry::make('beneficiary')->label('Bénéficiaire')
                        ->state(fn (Advance $record): ?string => $record->beneficiary?->getFilamentName()),
                    TextEntry::make('requested')->label('Demandée par')
                        ->state(fn (Advance $record): string => ($record->requester?->getFilamentName() ?? '—').' le '.$record->created_at?->format('d/m/Y')),
                ]),

            Section::make('Validation')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    TextEntry::make('decided')
                        ->label(fn (Advance $record): string => $record->status === AdvanceStatus::Rejetee ? 'Refusée par' : 'Validée par')
                        ->state(fn (Advance $record): ?string => $record->decided_by === null ? null
                            : ($record->decider?->getFilamentName() ?? '—').' le '.$record->decided_at?->format('d/m/Y'))
                        ->placeholder('En attente de validation'),
                    TextEntry::make('who_validates')
                        ->label('Qui peut la valider ?')
                        ->visible(fn (Advance $record): bool => $record->status === AdvanceStatus::Demandee)
                        ->state('Le chef de projet du projet ou le responsable financier, autre que le demandeur et le bénéficiaire'),
                    TextEntry::make('rejection_reason')->label('Motif du refus')->color('danger')
                        ->visible(fn (Advance $record): bool => $record->status === AdvanceStatus::Rejetee)
                        ->columnSpanFull(),
                ]),

            Section::make('Situation')
                ->columnSpanFull()
                ->description('Reste à justifier = versé − justifié − remboursé.')
                ->visible(fn (Advance $record): bool => $record->disbursed > 0)
                ->columns(4)
                ->schema([
                    TextEntry::make('disbursed')->label('Versé')
                        ->formatStateUsing(fn (int $state, Advance $record): string => $record->money($state))
                        ->helperText(fn (Advance $record): string => 'le '.$record->disbursed_on?->format('d/m/Y').' · '.($record->disbursement_method?->label() ?? '').($record->disbursement_reference ? ' · '.$record->disbursement_reference : '')),
                    TextEntry::make('justified')->label('Justifié')
                        ->state(fn (Advance $record): string => $record->money($record->justifiedAmount()))
                        ->helperText(fn (Advance $record): ?string => $record->pendingJustificationsAmount() > 0 ? $record->money($record->pendingJustificationsAmount()).' en attente d’acceptation' : null),
                    TextEntry::make('refunded')->label('Remboursé')
                        ->formatStateUsing(fn (int $state, Advance $record): string => $record->money($state))
                        ->helperText(fn (Advance $record): ?string => $record->refunded_on ? 'le '.$record->refunded_on->format('d/m/Y').($record->refund_reference ? ' · '.$record->refund_reference : '') : null),
                    TextEntry::make('remaining')->label('Reste à justifier')->weight('semibold')
                        ->state(fn (Advance $record): string => $record->money($record->remainingToJustify()))
                        ->color(fn (Advance $record): string => $record->isOverdue() ? 'danger' : ($record->remainingToJustify() > 0 ? 'warning' : 'success'))
                        ->helperText(fn (Advance $record): ?string => $record->isDisbursed() && $record->justify_by
                            ? ($record->isOverdue() ? 'En retard : à justifier avant le ' : 'À justifier avant le ').$record->justify_by->format('d/m/Y')
                            : null),
                ]),

            Section::make('Conversion')
                ->columnSpanFull()
                ->visible(fn (Advance $record): bool => $record->disbursed > 0 && $record->isConverted())
                ->columns(3)
                ->schema([
                    TextEntry::make('rate_text')->label('Taux figé au versement')
                        ->state(fn (Advance $record): string => Money::describeRate($record->rate ?? 1, $record->currency, $record->projectCurrency()))
                        ->helperText(fn (Advance $record): string => ($record->rate_source?->label() ?? '').($record->rate_date ? ' · '.$record->rate_date->format('d/m/Y') : '')),
                    TextEntry::make('disbursed_counter')->label('Versé, en devise du projet')
                        ->formatStateUsing(fn (int $state, Advance $record): string => Money::format($state, $record->projectCurrency())),
                    TextEntry::make('remaining_counter')->label('Reste à justifier, en devise du projet')
                        ->state(fn (Advance $record): string => Money::format($record->remainingCounter(), $record->projectCurrency())),
                ]),

            Section::make('Justifications')
                ->columnSpanFull()
                ->visible(fn (Advance $record): bool => $record->disbursed > 0)
                ->schema([
                    RepeatableEntry::make('justifications')
                        ->hiddenLabel()
                        ->placeholder('Aucune dépense présentée pour l’instant.')
                        ->columns(5)
                        ->schema([
                            TextEntry::make('spent_on')->label('Date')->date('d/m/Y'),
                            TextEntry::make('label')->label('Dépense')
                                ->url(fn (Expense $record): string => ExpenseResource::getUrl('view', ['record' => $record]))
                                ->color('primary'),
                            TextEntry::make('original_amount')->label('Montant')->formatStateUsing(fn (int $state, Expense $record): string => $record->originalMoney($state)),
                            TextEntry::make('status')->label('État')->badge(),
                            TextEntry::make('imputed')->label('Imputé sur l’avance')
                                ->state(fn (Expense $record): string => $record->originalMoney($record->settledOriginal())),
                        ]),
                ]),
        ]);
    }
}
