<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\Projects\Support;

use App\Enums\ProjectStatus;
use App\Models\Project;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Utilities\Get;

/**
 * Bouton « Changer le statut » d'un projet (RGP-07), partagé par la fiche et l'édition.
 */
final class ProjectTransitionAction
{
    public static function make(): Action
    {
        return Action::make('transition')
            ->label('Changer le statut')
            ->icon('heroicon-o-arrow-path')
            ->color('gray')
            ->visible(fn (Project $record): bool => $record->status->allowedTransitions() !== [])
            ->schema([
                Select::make('to_status')
                    ->label('Nouveau statut')
                    ->options(fn (Project $record): array => collect($record->status->allowedTransitions())
                        ->mapWithKeys(fn (ProjectStatus $s): array => [$s->value => $s->label()])
                        ->all())
                    ->required()
                    ->live(),
                Textarea::make('reason')
                    ->label('Motif')
                    ->rows(2)
                    ->required(fn (Get $get): bool => ($status = ProjectStatus::tryFrom((string) $get('to_status'))) !== null && $status->requiresReason())
                    ->helperText('Obligatoire pour une suspension ou une clôture.'),
            ])
            ->action(function (Project $record, array $data, object $livewire): void {
                ProjectTransition::apply($record, ProjectStatus::from($data['to_status']), $data['reason'] ?? null);

                if (method_exists($livewire, 'refreshFormData')) {
                    $livewire->refreshFormData(['status']);
                }
            });
    }
}
