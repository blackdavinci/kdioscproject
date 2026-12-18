<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\Expenses\Schemas;

use App\Models\Expense;
use App\Support\PrivateMedia;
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
            Section::make('Écriture')
                ->columnSpanFull()
                ->columns(4)
                ->schema([
                    TextEntry::make('label')->label('Libellé')->weight('semibold')->columnSpan(2),
                    TextEntry::make('kind')->label('Type')->badge(),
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
