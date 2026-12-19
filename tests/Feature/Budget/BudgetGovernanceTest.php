<?php

declare(strict_types=1);

use App\Actions\Budget\AlertBudgetThresholds;
use App\Actions\Budget\BudgetVersionWorkflow;
use App\Actions\Expenses\ExpenseWorkflow;
use App\Enums\BudgetVersionStatus;
use App\Enums\DirectionPermission;
use App\Enums\ExpenseStatus;
use App\Filament\App\Resources\BudgetLines\BudgetLineResource;
use App\Filament\App\Resources\BudgetLines\Pages\CreateBudgetLine;
use App\Filament\App\Resources\BudgetLines\Pages\EditBudgetLine;
use App\Filament\App\Resources\BudgetVersions\Pages\CreateBudgetVersion;
use App\Filament\App\Resources\BudgetVersions\Pages\EditBudgetVersion;
use App\Filament\App\Resources\BudgetVersions\Pages\ViewBudgetVersion;
use App\Models\BudgetLine;
use App\Models\BudgetVersion;
use App\Models\Donor;
use App\Models\Expense;
use App\Models\Organization;
use App\Models\Project;
use App\Models\ProjectDonor;
use App\Models\ProjectMember;
use App\Models\User;
use App\Notifications\TaskMailNotice;
use App\Support\Direction;
use App\Tenancy\TenantContext;
use Database\Seeders\RolesSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;

/**
 * Pouvoirs de direction, un financement par ligne (RM-19), budget versionné
 * (RM-12) et alertes à deux paliers (CDC v2.5 §6.6).
 */
function govUser(Organization $org, string $role): User
{
    app(PermissionRegistrar::class)->setPermissionsTeamId($org->id);
    $user = User::factory()->create(['organization_id' => $org->id]);
    $user->assignRole($role);

    return $user;
}

function actAsForGov(User $user, Organization $org): void
{
    app(PermissionRegistrar::class)->setPermissionsTeamId($org->id);
    Filament::setCurrentPanel(Filament::getPanel('app'));
    test()->actingAs($user);
    Filament::setTenant($org);
    app(TenantContext::class)->set($org->id);
}

beforeEach(function (): void {
    $this->seed(RolesSeeder::class);
    $this->org = Organization::factory()->create(['name' => 'ABLOGUI', 'currency' => 'GNF']);
    app(TenantContext::class)->set($this->org->id);

    $this->project = Project::factory()->create(['organization_id' => $this->org->id, 'currency' => 'GNF']);
    $this->donor = Donor::create(['organization_id' => $this->org->id, 'name' => 'Bailleur A', 'type' => 'bilateral']);
    ProjectDonor::create(['organization_id' => $this->org->id, 'project_id' => $this->project->id, 'donor_id' => $this->donor->id]);

    $this->line = BudgetLine::factory()->create([
        'organization_id' => $this->org->id,
        'project_id' => $this->project->id,
        'label' => 'Formation',
        'amount' => 10_000_000,
        'donor_id' => $this->donor->id,
    ]);

    $this->admin = govUser($this->org, 'admin');
    $this->financier = govUser($this->org, 'responsable_financier');
    $this->chef = govUser($this->org, 'chef_projet');
    $this->agent = govUser($this->org, 'agent_terrain');
    ProjectMember::create(['project_id' => $this->project->id, 'user_id' => $this->chef->id]);
});

it('réserve les pouvoirs de direction à l’admin, sauf s’il les accorde', function (): void {
    expect(Direction::can($this->admin, DirectionPermission::ApprouverBudgets))->toBeTrue()
        ->and(Direction::can($this->financier, DirectionPermission::ApprouverBudgets))->toBeFalse();

    Direction::sync($this->financier, [DirectionPermission::ApprouverBudgets->value]);

    expect(Direction::can($this->financier->fresh(), DirectionPermission::ApprouverBudgets))->toBeTrue()
        ->and(Direction::can($this->financier->fresh(), DirectionPermission::ValiderAuDelaSeuil))->toBeFalse()
        ->and(Direction::granted($this->financier->fresh()))->toBe(['approuver_budgets'])
        ->and(Direction::holders($this->org->id, DirectionPermission::ApprouverBudgets)->pluck('id')->all())
        ->toContain($this->admin->id, $this->financier->id);
});

it('laisse valider au-delà du seuil la personne qui en a reçu le pouvoir', function (): void {
    $this->org->update(['settings' => ['finance' => ['validation_threshold' => 1_000_000]]]);
    $expense = Expense::factory()->pending()->create([
        'organization_id' => $this->org->id,
        'project_id' => $this->project->id,
        'budget_line_id' => $this->line->id,
        'amount' => 2_000_000,
        'recorded_by' => $this->agent->id,
    ]);

    expect(ExpenseWorkflow::canDecide($this->financier, $expense))->toBeFalse();

    Direction::sync($this->financier, [DirectionPermission::ValiderAuDelaSeuil->value]);
    ExpenseWorkflow::validate($expense, $this->financier->fresh());

    expect($expense->fresh()->status)->toBe(ExpenseStatus::Validee);
});

it('rattache une ligne à un seul financement, parmi les bailleurs du projet (RM-19)', function (): void {
    $other = Project::factory()->create(['organization_id' => $this->org->id]);
    actAsForGov($this->financier, $this->org);

    Livewire::test(CreateBudgetLine::class)
        ->fillForm([
            'project_id' => $other->id,
            'label' => 'Transport',
            'amount' => 500_000,
            'donor_id' => $this->donor->id,
            'threshold_percent' => 80,
        ])
        ->call('create')
        ->assertHasFormErrors(['donor_id']);

    Livewire::test(CreateBudgetLine::class)
        ->fillForm([
            'project_id' => $other->id,
            'label' => 'Transport',
            'amount' => 500_000,
            'threshold_percent' => 80,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(BudgetLine::query()->where('project_id', $other->id)->firstOrFail()->donor_id)->toBeNull();
});

it('prépare une version en recopiant les lignes, une seule ouverte à la fois', function (): void {
    expect(fn () => BudgetVersionWorkflow::prepare($this->project, $this->agent))->toThrow(ValidationException::class);

    $version = BudgetVersionWorkflow::prepare($this->project, $this->chef, 'Budget de départ');

    expect($version->number)->toBe(1)
        ->and($version->name())->toBe('Budget initial')
        ->and($version->status)->toBe(BudgetVersionStatus::Brouillon)
        ->and($version->lines()->count())->toBe(1)
        ->and($version->lines()->first()->previous_amount)->toBeNull()
        ->and($version->total())->toBe(10_000_000);

    expect(fn () => BudgetVersionWorkflow::prepare($this->project, $this->financier))->toThrow(ValidationException::class);

    // Le budget est désormais versionné : plus de ligne créée hors version.
    expect($this->project->budgetIsVersioned())->toBeTrue()
        ->and(BudgetLineResource::canDelete($this->line))->toBeFalse();
});

it('soumet, fait approuver par la direction, et garde la version initiale (RM-12)', function (): void {
    $initial = BudgetVersionWorkflow::prepare($this->project, $this->chef);
    BudgetVersionWorkflow::submit($initial, $this->chef);
    expect(DB::table('notifications')->where('notifiable_id', $this->admin->id)->count())->toBe(1);

    expect(fn () => BudgetVersionWorkflow::approve($initial->fresh(), $this->financier))->toThrow(ValidationException::class);
    BudgetVersionWorkflow::approve($initial->fresh(), $this->admin);

    expect($initial->fresh()->status)->toBe(BudgetVersionStatus::EnVigueur)
        ->and($this->project->budgetInForce()?->id)->toBe($initial->id);

    // Révision : la ligne Formation baisse, une ligne nouvelle apparaît.
    $revision = BudgetVersionWorkflow::prepare($this->project, $this->financier, 'Avenant n° 1');
    $revision->lines()->first()->update(['amount' => 7_000_000]);
    $revision->lines()->create([
        'organization_id' => $this->org->id,
        'label' => 'Suivi-évaluation',
        'amount' => 3_000_000,
        'donor_id' => $this->donor->id,
    ]);

    expect($revision->lines()->first()->previous_amount)->toBe(10_000_000)
        ->and($revision->name())->toBe('Révision 1');

    BudgetVersionWorkflow::submit($revision, $this->financier);
    BudgetVersionWorkflow::approve($revision->fresh(), $this->admin);

    expect($this->line->fresh()->amount)->toBe(7_000_000)
        ->and(BudgetLine::query()->where('project_id', $this->project->id)->where('label', 'Suivi-évaluation')->value('amount'))->toBe(3_000_000)
        ->and($initial->fresh()->status)->toBe(BudgetVersionStatus::Remplacee)
        ->and($initial->fresh()->total())->toBe(10_000_000)
        ->and($revision->fresh()->status)->toBe(BudgetVersionStatus::EnVigueur);
});

it('refuse avec motif, et ne descend jamais une ligne sous le réalisé', function (): void {
    Expense::factory()->create([
        'organization_id' => $this->org->id,
        'project_id' => $this->project->id,
        'budget_line_id' => $this->line->id,
        'amount' => 4_000_000,
    ]);

    $version = BudgetVersionWorkflow::prepare($this->project, $this->financier);
    $version->lines()->first()->update(['amount' => 3_000_000]);

    expect(fn () => BudgetVersionWorkflow::submit($version, $this->financier))->toThrow(ValidationException::class);

    $version->lines()->first()->update(['amount' => 5_000_000]);
    BudgetVersionWorkflow::submit($version, $this->financier);

    expect(fn () => BudgetVersionWorkflow::reject($version->fresh(), $this->admin, '  '))->toThrow(ValidationException::class);
    BudgetVersionWorkflow::reject($version->fresh(), $this->admin, 'Justifier la baisse de la formation.');

    expect($version->fresh())
        ->status->toBe(BudgetVersionStatus::Brouillon)
        ->rejection_reason->toBe('Justifier la baisse de la formation.')
        ->and($this->line->fresh()->amount)->toBe(10_000_000);
});

it('fige le montant d’une ligne d’un budget versionné dans son formulaire', function (): void {
    BudgetVersionWorkflow::prepare($this->project, $this->financier);
    actAsForGov($this->financier, $this->org);

    Livewire::test(EditBudgetLine::class, ['record' => $this->line->getRouteKey()])
        ->fillForm(['amount' => 99_000_000, 'label' => 'Formation des relais'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($this->line->fresh())
        ->amount->toBe(10_000_000)
        ->label->toBe('Formation des relais');
});

it('mène la version par les écrans : préparer, soumettre, approuver', function (): void {
    actAsForGov($this->financier, $this->org);

    Livewire::test(CreateBudgetVersion::class)
        ->fillForm(['project_id' => $this->project->id, 'reason' => 'Budget de départ'])
        ->call('create')
        ->assertHasNoFormErrors();

    $version = BudgetVersion::query()->where('project_id', $this->project->id)->firstOrFail();

    Livewire::test(ViewBudgetVersion::class, ['record' => $version->getRouteKey()])
        ->assertActionHidden('approve')
        ->callAction('submit');

    expect($version->fresh()->status)->toBe(BudgetVersionStatus::Soumise);

    actAsForGov($this->admin, $this->org);
    Livewire::test(ViewBudgetVersion::class, ['record' => $version->getRouteKey()])
        ->assertSee('Formation')
        ->callAction('approve');

    expect($version->fresh()->status)->toBe(BudgetVersionStatus::EnVigueur);

    // En vigueur : plus de modification, ni par le bouton ni par l'URL.
    Livewire::test(ViewBudgetVersion::class, ['record' => $version->getRouteKey()])
        ->assertActionHidden('edit')
        ->assertActionHidden('delete');
    Livewire::test(EditBudgetVersion::class, ['record' => $version->getRouteKey()])
        ->assertForbidden();
});

it('alerte au seuil puis à 100 %, une fois par palier', function (): void {
    Notification::fake();
    $this->line->update(['threshold_percent' => 80]);

    $spend = fn (int $amount) => Expense::factory()->create([
        'organization_id' => $this->org->id,
        'project_id' => $this->project->id,
        'budget_line_id' => $this->line->id,
        'amount' => $amount,
    ]);

    $spend(8_500_000);
    expect((new AlertBudgetThresholds)->handle())->toBe(2) // admin + financier
        ->and($this->line->fresh()->alert_level)->toBe(1)
        ->and((new AlertBudgetThresholds)->handle())->toBe(0);

    $spend(1_500_000);
    expect((new AlertBudgetThresholds)->handle())->toBe(2)
        ->and($this->line->fresh()->alert_level)->toBe(2)
        ->and((new AlertBudgetThresholds)->handle())->toBe(0);

    Notification::assertSentTo($this->financier, TaskMailNotice::class);
});
