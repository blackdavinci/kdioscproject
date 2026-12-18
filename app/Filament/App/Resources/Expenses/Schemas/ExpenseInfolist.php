<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\Expenses\Schemas;

use App\Actions\Expenses\ExpenseWorkflow;
use App\Enums\ExpenseStatus;
use App\Filament\App\Resources\Advances\AdvanceResource;
use App\Models\Expense;
use App\Support\PrivateMedia;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Fiche de consultation d'une dépense (ou d'un engagement) et de son justificatif.
 */
class ExpenseInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('La dépense')
                ->columnSpanFull()
                ->columns(4)
                ->schema([
                    TextEntry::make('label')->label('Objet')->weight('semibold')->columnSpan(2),
                    TextEntry::make('status')->label('État')->badge(),
                    TextEntry::make('amount_gnf')
                        ->label('Montant')
                        ->weight('semibold')
                        ->formatStateUsing(fn (int $state): string => number_format($state, 0, ',', ' ').' GNF'),
                    TextEntry::make('spent_on')->label('Date')->date('d/m/Y'),
                ]),

            Section::make('Rattachement')
                ->columnSpanFull()
                ->columns(3)
                ->schema([
                    TextEntry::make('project.title')->label('Projet'),
                    TextEntry::make('budgetLine.label')->label('Ligne budgétaire'),
                    TextEntry::make('activity.title')->label('Activité')->placeholder('—'),
                ]),

            Section::make('Validation')
                ->columnSpanFull()
                ->columns(3)
                ->schema([
                    TextEntry::make('requested')
                        ->label('Demandée par')
                        ->state(fn (Expense $record): string => ($record->requester?->getFilamentName() ?? '—').' le '.$record->created_at?->format('d/m/Y')),
                    TextEntry::make('decided')
                        ->label(fn (Expense $record): string => $record->status === ExpenseStatus::Rejetee ? 'Refusée par' : 'Validée par')
                        ->state(fn (Expense $record): ?string => $record->decided_by === null ? null
                            : ($record->decider?->getFilamentName() ?? '—').' le '.$record->decided_at?->format('d/m/Y'))
                        ->placeholder('En attente de validation'),
                    TextEntry::make('advance.purpose')
                        ->label('Justifie l’avance')
                        ->visible(fn (Expense $record): bool => $record->advance_id !== null)
                        ->url(fn (Expense $record): ?string => $record->advance_id ? AdvanceResource::getUrl('view', ['record' => $record->advance_id]) : null)
                        ->color('primary'),
                    TextEntry::make('who_validates')
                        ->label('Qui peut la valider ?')
                        ->visible(fn (Expense $record): bool => $record->isPending())
                        ->state(fn (Expense $record): string => $record->advance_id !== null
                            ? 'Le responsable financier, autre que le bénéficiaire de l’avance'
                            : (ExpenseWorkflow::isAboveThreshold($record)
                            ? 'La direction (au-delà du seuil de validation)'
                            : 'Le chef de projet du projet ou le responsable financier, autre que le demandeur')),
                    TextEntry::make('rejection_reason')
                        ->label('Motif du refus')
                        ->color('danger')
                        ->visible(fn (Expense $record): bool => $record->status === ExpenseStatus::Rejetee)
                        ->columnSpanFull(),
                ]),

            Section::make('Paiements')
                ->columnSpanFull()
                ->visible(fn (Expense $record): bool => $record->isValidated())
                ->columns(3)
                ->schema([
                    TextEntry::make('paid')
                        ->label('Payé')
                        ->state(fn (Expense $record): string => number_format($record->paidAmount(), 0, ',', ' ').' GNF')
                        ->helperText(fn (Expense $record): ?string => $record->settledAmount() > 0
                            ? 'dont '.number_format($record->settledAmount(), 0, ',', ' ').' GNF réglés par l’avance (sans nouveau décaissement)'
                            : null),
                    TextEntry::make('remaining')
                        ->label('Reste à payer')
                        ->weight('semibold')
                        ->color(fn (Expense $record): string => $record->remainingToPay() > 0 ? 'warning' : 'success')
                        ->state(fn (Expense $record): string => $record->remainingToPay() > 0
                            ? number_format($record->remainingToPay(), 0, ',', ' ').' GNF'
                            : 'Entièrement payée'),
                    RepeatableEntry::make('payments')
                        ->label('Paiements constatés')
                        ->placeholder('Aucun paiement constaté pour l’instant.')
                        ->columns(4)
                        ->columnSpanFull()
                        ->schema([
                            TextEntry::make('paid_on')->label('Date')->date('d/m/Y'),
                            TextEntry::make('amount_gnf')->label('Montant')->formatStateUsing(fn (int $state): string => number_format($state, 0, ',', ' ').' GNF'),
                            TextEntry::make('method')->label('Mode'),
                            TextEntry::make('reference')->label('Référence')->placeholder('—'),
                        ]),
                ]),

            Section::make('Justificatif')
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('proof')
                        ->hiddenLabel()
                        ->state(fn (Expense $record): ?string => $record->getFirstMedia('justificatif')?->file_name)
                        ->url(fn (Expense $record): ?string => PrivateMedia::url($record->getFirstMedia('justificatif')), shouldOpenInNewTab: true)
                        ->icon(Heroicon::OutlinedPaperClip)
                        ->color('primary')
                        ->placeholder('Aucun justificatif joint.'),
                ]),
        ]);
    }
}
