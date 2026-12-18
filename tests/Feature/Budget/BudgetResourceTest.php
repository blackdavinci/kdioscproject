<?php

declare(strict_types=1);

use App\Enums\ExpenseStatus;
use App\Filament\App\Pages\BudgetTracking;
use App\Filament\App\Resources\BudgetLines\BudgetLineResource;
use App\Filament\App\Resources\Expenses\ExpenseResource;
use App\Filament\App\Resources\Expenses\Pages\CreateExpense;
use App\Models\BudgetLine;
use App\Models\Organization;
use App\Models\Project;
use App\Models\User;
use App\Tenancy\TenantContext;
use Database\Seeders\RolesSeeder;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Permission\PermissionRegistrar;

function bootBudget(Organization $org, string $role): User
{
    app(PermissionRegistrar::class)->setPermissionsTeamId($org->id);
    $user = User::factory()->create(['organization_id' => $org->id]);
    $user->assignRole($role);

    Filament::setCurrentPanel(Filament::getPanel('app'));
    test()->actingAs($user);
    Filament::setTenant($org);
    app(TenantContext::class)->set($org->id);

    return $user;
}

beforeEach(function (): void {
    $this->seed(RolesSeeder::class);
    $this->org = Organization::factory()->create(['name' => 'ABLOGUI']);
});

it('enregistre une demande de dépense, qui ne compte qu’une fois validée (RGB-04)', function (): void {
    $me = bootBudget($this->org, 'responsable_financier');
    $project = Project::factory()->create(['organization_id' => $this->org->id]);
    $line = BudgetLine::factory()->create(['organization_id' => $this->org->id, 'project_id' => $project->id, 'amount' => 1_000_000]);

    Livewire::test(CreateExpense::class)
        ->fillForm([
            'project_id' => $project->id,
            'budget_line_id' => $line->id,
            'label' => 'Achat de fournitures',
            'original_amount' => 300_000,
            'spent_on' => now()->toDateString(),
            'justificatif' => [UploadedFile::fake()->createWithContent('facture.pdf', "%PDF-1.4\n%%EOF")],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $expense = $line->expenses()->firstOrFail();
    expect($expense->recorded_by)->toBe($me->id)
        ->and($expense->status)->toBe(ExpenseStatus::Demandee)
        ->and($expense->getFirstMedia('justificatif'))->not->toBeNull()
        ->and($line->spent())->toBe(0)
        ->and($line->pendingRequests())->toBe(300_000);
});

it('exporte l’état budgétaire d’un projet en Excel (RGB-08)', function (): void {
    Excel::fake();
    bootBudget($this->org, 'responsable_financier');
    $project = Project::factory()->create(['organization_id' => $this->org->id]);
    BudgetLine::factory()->create(['organization_id' => $this->org->id, 'project_id' => $project->id]);

    Livewire::test(BudgetTracking::class)
        ->set('projectId', $project->id)
        ->call('export');

    Excel::assertDownloaded('etat-budgetaire-'.$project->id.'.xlsx');
});

it('réserve la gestion budgétaire, jamais au bailleur', function (): void {
    bootBudget($this->org, 'responsable_financier');
    expect(BudgetLineResource::canAccess())->toBeTrue()
        ->and(ExpenseResource::canAccess())->toBeTrue();

    bootBudget($this->org, 'bailleur');
    expect(BudgetLineResource::canAccess())->toBeFalse()
        ->and(ExpenseResource::canAccess())->toBeFalse();

    // Tout membre d'un projet peut demander une dépense (CDC v2.5 §6.6).
    bootBudget($this->org, 'agent_terrain');
    expect(ExpenseResource::canAccess())->toBeTrue()
        ->and(BudgetLineResource::canAccess())->toBeFalse();
});
