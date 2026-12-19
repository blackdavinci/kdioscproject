<?php

declare(strict_types=1);

namespace App\Filament\App\Pages;

use App\Actions\Budget\BudgetVersionWorkflow;
use App\Exports\BudgetStateExport;
use App\Filament\App\Resources\BudgetVersions\BudgetVersionResource;
use App\Models\BudgetLine;
use App\Models\BudgetVersion;
use App\Models\Project;
use App\Models\User;
use App\Support\Money;
use App\Support\ProjectFinance;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use UnitEnum;

/**
 * Tableau de suivi budgétaire (RGB-06) : par projet, budget vs engagé vs dépensé
 * vs disponible par ligne, taux de consommation coloré, export Excel (RGB-08).
 *
 * @property string|null $projectId
 */
class BudgetTracking extends Page
{
    protected string $view = 'filament.app.pages.budget-tracking';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static string|UnitEnum|null $navigationGroup = 'Budget';

    protected static ?string $navigationLabel = 'Suivi du budget';

    protected static ?string $title = 'Suivi du budget';

    protected static ?int $navigationSort = 1;

    public ?string $projectId = null;

    public function mount(): void
    {
        $this->projectId = $this->projectOptions()->keys()->first();
    }

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && $user->hasAnyRole(['admin', 'responsable_financier', 'chef_projet', 'responsable_se']);
    }

    /**
     * @return Collection<string, string>
     */
    public function projectOptions(): Collection
    {
        return Project::query()->orderBy('title')->pluck('title', 'id');
    }

    /**
     * @return Collection<int, BudgetLine>
     */
    public function lines(): Collection
    {
        if ($this->projectId === null) {
            return collect();
        }

        return BudgetLine::query()
            ->where('project_id', $this->projectId)
            ->with('category')
            ->orderBy('label')
            ->get();
    }

    /**
     * @return array<string, int>
     */
    public function totals(): array
    {
        $lines = $this->lines();

        return [
            'budget' => (int) $lines->sum('amount'),
            'committed' => (int) $lines->sum(fn (BudgetLine $l): int => $l->committed()),
            'spent' => (int) $lines->sum(fn (BudgetLine $l): int => $l->spent()),
            'paid' => (int) $lines->sum(fn (BudgetLine $l): int => $l->paid()),
            'available' => (int) $lines->sum(fn (BudgetLine $l): int => $l->available()),
        ];
    }

    /**
     * Situation de trésorerie du projet (définitions uniques du CDC v2.5 §6.6).
     * Aucun de ces montants n'est un solde bancaire.
     *
     * @return array<string, int>
     */
    public function treasury(): array
    {
        if ($this->projectId === null) {
            return [];
        }

        return ProjectFinance::for($this->projectId);
    }

    /**
     * Version du budget en vigueur (RM-12), ou avertissement si le budget
     * n'est pas encore approuvé.
     *
     * @return array{text: string, approved: bool, url: ?string}|null
     */
    public function versionNote(): ?array
    {
        $project = Project::query()->find($this->projectId);

        if (! $project instanceof Project) {
            return null;
        }

        $url = BudgetVersionResource::canAccess() ? BudgetVersionResource::getUrl('index') : null;
        $inForce = $project->budgetInForce();
        $open = BudgetVersionWorkflow::openVersion($project);
        $pending = $open instanceof BudgetVersion ? ' · '.$open->name().' : '.mb_strtolower($open->status->getLabel()) : '';

        if ($inForce instanceof BudgetVersion) {
            return [
                'text' => 'Approuvé = '.$inForce->name().', en vigueur depuis le '.($inForce->approved_at?->format('d/m/Y') ?? '—').$pending,
                'approved' => true,
                'url' => $url,
            ];
        }

        return [
            'text' => 'Budget pas encore approuvé : les montants affichés sont ceux en préparation.'.$pending,
            'approved' => false,
            'url' => $url,
        ];
    }

    /** Devise du budget du projet choisi. */
    public function currency(): string
    {
        return (string) (Project::query()->whereKey($this->projectId)->value('currency') ?? 'GNF');
    }

    public function money(int $minor): string
    {
        return Money::format($minor, $this->currency(), false);
    }

    public function export(): ?BinaryFileResponse
    {
        if ($this->projectId === null) {
            return null;
        }

        $export = new BudgetStateExport($this->projectId);

        return Excel::download($export, 'etat-budgetaire-'.$this->projectId.'.xlsx');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')
                ->label('Exporter en Excel')
                ->icon('heroicon-o-arrow-down-tray')
                ->visible(fn (): bool => $this->projectId !== null)
                ->action('export'),
        ];
    }
}
