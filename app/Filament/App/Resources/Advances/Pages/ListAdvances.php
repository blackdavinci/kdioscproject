<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\Advances\Pages;

use App\Enums\AdvanceStatus;
use App\Filament\App\Resources\Advances\AdvanceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListAdvances extends ListRecords
{
    protected static string $resource = AdvanceResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Demander une avance')];
    }

    /** @return array<string, Tab> */
    public function getTabs(): array
    {
        $status = fn (AdvanceStatus $s): \Closure => fn (Builder $q): Builder => $q->where('status', $s->value);

        return [
            'all' => Tab::make('Toutes'),
            'pending' => Tab::make('À valider')
                ->badge(fn (): int => AdvanceResource::getEloquentQuery()->where('status', AdvanceStatus::Demandee->value)->count())
                ->badgeColor('warning')
                ->modifyQueryUsing($status(AdvanceStatus::Demandee)),
            'to_disburse' => Tab::make('À verser')->modifyQueryUsing($status(AdvanceStatus::Validee)),
            'open' => Tab::make('À justifier')->modifyQueryUsing($status(AdvanceStatus::Versee)),
            'overdue' => Tab::make('En retard')
                ->badge(fn (): int => AdvanceResource::getEloquentQuery()->where('status', AdvanceStatus::Versee->value)->whereDate('justify_by', '<', today())->count())
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $q): Builder => $q->where('status', AdvanceStatus::Versee->value)->whereDate('justify_by', '<', today())),
            'closed' => Tab::make('Clôturées')->modifyQueryUsing($status(AdvanceStatus::Cloturee)),
        ];
    }
}
