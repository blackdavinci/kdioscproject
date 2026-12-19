<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\BudgetVersions\Schemas;

use App\Models\BudgetVersion;
use App\Models\BudgetVersionLine;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BudgetVersionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('La version')
                ->columnSpanFull()
                ->columns(4)
                ->schema([
                    TextEntry::make('project.title')->label('Projet')->columnSpan(2),
                    TextEntry::make('name')->label('Version')->state(fn (BudgetVersion $record): string => $record->name())->weight('semibold'),
                    TextEntry::make('status')->label('État')->badge(),
                    TextEntry::make('total')->label('Montant total')
                        ->state(fn (BudgetVersion $record): string => $record->money($record->total()))
                        ->weight('semibold')
                        ->helperText(fn (BudgetVersion $record): ?string => ($prev = $record->previousTotal()) === null
                            ? null
                            : 'contre '.$record->money($prev).' en vigueur à la préparation'),
                    TextEntry::make('reason')->label('Motif')->placeholder('—')->columnSpan(3),
                    TextEntry::make('rejection_reason')
                        ->label('Motif du dernier refus')
                        ->color('danger')
                        ->visible(fn (BudgetVersion $record): bool => filled($record->rejection_reason))
                        ->columnSpanFull(),
                ]),

            Section::make('Parcours')
                ->columnSpanFull()
                ->columns(3)
                ->schema([
                    TextEntry::make('creator_name')->label('Préparée par')->state(fn (BudgetVersion $record): ?string => $record->creator?->getFilamentName())->placeholder('—')
                        ->helperText(fn (BudgetVersion $record): ?string => $record->created_at?->format('d/m/Y')),
                    TextEntry::make('submitter_name')->label('Soumise par')->state(fn (BudgetVersion $record): ?string => $record->submitter?->getFilamentName())->placeholder('Pas encore soumise')
                        ->helperText(fn (BudgetVersion $record): ?string => $record->submitted_at?->format('d/m/Y')),
                    TextEntry::make('approver_name')->label('Approuvée par')->state(fn (BudgetVersion $record): ?string => $record->approver?->getFilamentName())
                        ->placeholder(fn (BudgetVersion $record): string => $record->approved_at !== null ? 'Reprise de l’existant' : 'Pas encore approuvée')
                        ->helperText(fn (BudgetVersion $record): ?string => $record->approved_at?->format('d/m/Y')),
                ]),

            Section::make('Lignes')
                ->columnSpanFull()
                ->schema([
                    RepeatableEntry::make('lines')
                        ->label('Lignes')
                        ->hiddenLabel()
                        ->table([
                            TableColumn::make('Ligne'),
                            TableColumn::make('Rubrique'),
                            TableColumn::make('Financement'),
                            TableColumn::make('En vigueur avant'),
                            TableColumn::make('Montant'),
                            TableColumn::make('Écart'),
                        ])
                        ->schema([
                            TextEntry::make('label')->label('Ligne'),
                            TextEntry::make('category.name')->label('Rubrique')->placeholder('—'),
                            TextEntry::make('donor.name')->label('Financement')->placeholder('Fonds propres'),
                            TextEntry::make('previous_amount')
                                ->label('En vigueur avant')
                                ->placeholder(fn (BudgetVersionLine $record): string => $record->budget_line_id === null || $record->version?->number === 1 ? '—' : 'Nouvelle ligne')
                                ->formatStateUsing(fn (int $state, BudgetVersionLine $record): string => $record->version?->money($state) ?? (string) $state)
                                ->alignEnd(),
                            TextEntry::make('amount')
                                ->label('Montant')
                                ->formatStateUsing(fn (int $state, BudgetVersionLine $record): string => $record->version?->money($state) ?? (string) $state)
                                ->weight('semibold')
                                ->alignEnd(),
                            TextEntry::make('gap')
                                ->label('Écart')
                                ->state(fn (BudgetVersionLine $record): ?string => ($gap = $record->gap()) === null || $gap === 0
                                    ? null
                                    : ($gap > 0 ? '+' : '−').($record->version?->money(abs($gap)) ?? (string) abs($gap)))
                                ->color(fn (BudgetVersionLine $record): string => ($record->gap() ?? 0) < 0 ? 'danger' : 'success')
                                ->placeholder('—')
                                ->alignEnd(),
                        ]),
                ]),
        ]);
    }
}
