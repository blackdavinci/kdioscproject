<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\AnnualPlans\Pages;

use App\Filament\App\Resources\Activities\ActivityResource;
use App\Filament\App\Resources\AnnualPlans\AnnualPlanResource;
use App\Filament\App\Resources\AnnualPlans\Support\AnnualPlanBoard;
use App\Models\AnnualObjective;
use App\Models\AnnualPlan;
use App\Models\Project;
use App\Models\User;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Illuminate\Support\Carbon;

/**
 * Vue consolidée de l'exercice (CDC v2.5 §6.2) : programmation par mois ou par
 * trimestre, filtres par projet et par responsable.
 */
class AnnualPlanYear extends Page
{
    use InteractsWithRecord;

    protected static string $resource = AnnualPlanResource::class;

    protected string $view = 'filament.app.annual-plans.year';

    public ?string $project = null;

    public ?string $responsible = null;

    public ?string $quarter = null;

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);

        abort_unless(AnnualPlanResource::canView($this->record), 403);
    }

    public function getTitle(): string
    {
        return 'Vue de l’année — '.$this->plan()->title;
    }

    public function getBreadcrumb(): string
    {
        return 'Vue de l’année';
    }

    public function plan(): AnnualPlan
    {
        /** @var AnnualPlan $plan */
        $plan = $this->getRecord();

        return $plan;
    }

    /** @return list<Carbon> */
    public function months(): array
    {
        return AnnualPlanBoard::months($this->plan(), $this->quarterNumber());
    }

    /** @return list<array{objective: ?AnnualObjective, rows: list<array<string, mixed>>}> */
    public function groups(): array
    {
        return AnnualPlanBoard::groups($this->plan(), ActivityResource::getEloquentQuery(), $this->project, $this->responsible, $this->quarterNumber());
    }

    /** @return array<string, string> */
    public function projectOptions(): array
    {
        return [AnnualPlanBoard::ORGANIZATION => 'Activités de l’organisation (hors projet)']
            + Project::query()->orderBy('title')->pluck('title', 'id')->all();
    }

    /** @return array<string, string> */
    public function responsibleOptions(): array
    {
        $ids = $this->plan()->activitiesQuery()->whereNotNull('responsible_user_id')->distinct()->pluck('responsible_user_id');

        return User::query()->whereIn('id', $ids)->get()
            ->mapWithKeys(fn (User $u): array => [$u->id => $u->getFilamentName()])
            ->sort()
            ->all();
    }

    /** @return array<int, string> */
    public function quarterOptions(): array
    {
        $months = AnnualPlanBoard::months($this->plan());
        $options = [];

        for ($q = 1; $q <= 4; $q++) {
            $first = $months[($q - 1) * 3];
            $last = $months[($q - 1) * 3 + 2];
            $options[$q] = "Trimestre {$q} (".$first->translatedFormat('M').' – '.$last->translatedFormat('M Y').')';
        }

        return $options;
    }

    private function quarterNumber(): ?int
    {
        return in_array((int) $this->quarter, [1, 2, 3, 4], true) ? (int) $this->quarter : null;
    }
}
