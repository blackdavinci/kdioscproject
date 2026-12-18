<?php

declare(strict_types=1);

use App\Enums\ActivityStatus;
use App\Enums\AnnualPlanStatus;
use App\Enums\LogframeNodeType;
use App\Filament\App\Resources\Activities\ActivityResource;
use App\Filament\App\Resources\Activities\Pages\CreateActivity;
use App\Filament\App\Resources\Activities\Schemas\ActivityForm;
use App\Filament\App\Resources\Activities\Support\DuplicateActivitySeries;
use App\Filament\App\Resources\AnnualPlans\Pages\CreateAnnualPlan;
use App\Filament\App\Resources\AnnualPlans\Pages\ViewAnnualPlan;
use App\Filament\App\Resources\AnnualPlans\RelationManagers\ObjectivesRelationManager;
use App\Filament\App\Resources\AnnualPlans\Support\AnnualPlanBoard;
use App\Models\Activity;
use App\Models\AnnualPlan;
use App\Models\LogframeNode;
use App\Models\Organization;
use App\Models\Project;
use App\Models\User;
use App\Tenancy\TenantContext;
use Database\Seeders\RolesSeeder;
use Filament\Facades\Filament;
use Illuminate\Database\QueryException;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;

function planUser(Organization $org, string $role): User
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

/** Plan de l'exercice 2026 (janvier → décembre) avec deux objectifs. */
function planWithObjectives(): AnnualPlan
{
    [$start, $end] = AnnualPlan::periodFor(2026);
    $plan = AnnualPlan::create(['year' => 2026, 'title' => 'Plan 2026', 'starts_on' => $start, 'ends_on' => $end]);
    $plan->objectives()->create(['title' => 'Former 200 jeunes']);
    $plan->objectives()->create(['title' => 'Renforcer l’équipe']);

    return $plan;
}

beforeEach(function (): void {
    $this->seed(RolesSeeder::class);
    $this->org = Organization::factory()->create(['name' => 'ABLOGUI', 'slug' => 'ablogui']);
    $this->travelTo('2026-03-10');
});

it('crée le plan d’un exercice selon le mois de début d’année fiscale et refuse un doublon', function (): void {
    $this->org->update(['fiscal_year_start' => 7]);
    planUser($this->org, 'admin');

    Livewire::test(CreateAnnualPlan::class)
        ->fillForm(['year' => 2025, 'title' => 'Plan de travail — Exercice 2025-2026'])
        ->call('create')
        ->assertHasNoFormErrors();

    $plan = AnnualPlan::sole();
    expect($plan->starts_on->toDateString())->toBe('2025-07-01')
        ->and($plan->ends_on->toDateString())->toBe('2026-06-30')
        ->and($plan->status)->toBe(AnnualPlanStatus::Brouillon);

    Livewire::test(CreateAnnualPlan::class)
        ->fillForm(['year' => 2025, 'title' => 'Doublon'])
        ->call('create')
        ->assertHasFormErrors(['year']);
});

it('numérote les objectifs et ne les laisse modifier qu’à l’admin, tant que le plan n’est pas validé', function (): void {
    $admin = planUser($this->org, 'admin');
    $plan = planWithObjectives();

    expect($plan->objectives()->pluck('code')->all())->toBe(['O1', 'O2']);

    Livewire::test(ObjectivesRelationManager::class, ['ownerRecord' => $plan, 'pageClass' => ViewAnnualPlan::class])
        ->assertTableActionVisible('create');

    Livewire::test(ViewAnnualPlan::class, ['record' => $plan->getKey()])
        ->callAction('validatePlan');

    $plan->refresh();
    expect($plan->status)->toBe(AnnualPlanStatus::Valide)
        ->and($plan->validated_by)->toBe($admin->id);

    Livewire::test(ObjectivesRelationManager::class, ['ownerRecord' => $plan, 'pageClass' => ViewAnnualPlan::class])
        ->assertTableActionHidden('create');

    Livewire::test(ViewAnnualPlan::class, ['record' => $plan->getKey()])
        ->assertActionHidden('edit')
        ->callAction('reopenPlan');

    expect($plan->fresh()->status)->toBe(AnnualPlanStatus::Brouillon);

    planUser($this->org, 'chef_projet');
    Livewire::test(ObjectivesRelationManager::class, ['ownerRecord' => $plan->fresh(), 'pageClass' => ViewAnnualPlan::class])
        ->assertTableActionHidden('create');
    Livewire::test(ViewAnnualPlan::class, ['record' => $plan->getKey()])
        ->assertActionHidden('validatePlan');
});

it('refuse de valider un plan sans objectif', function (): void {
    planUser($this->org, 'admin');
    [$start, $end] = AnnualPlan::periodFor(2026);
    $plan = AnnualPlan::create(['year' => 2026, 'title' => 'Plan vide', 'starts_on' => $start, 'ends_on' => $end]);

    Livewire::test(ViewAnnualPlan::class, ['record' => $plan->getKey()])
        ->callAction('validatePlan');

    expect($plan->fresh()->status)->toBe(AnnualPlanStatus::Brouillon);
});

it('crée une activité de l’organisation sans projet et la rattache aux objectifs de son exercice (RM-03)', function (): void {
    planUser($this->org, 'admin');
    $plan = planWithObjectives();
    [$o1, $o2] = $plan->objectives()->get()->all();

    Livewire::test(CreateActivity::class)
        ->fillForm([
            'title' => 'Assemblée générale annuelle',
            'planned_start' => '2026-04-18',
            'annualObjectives' => [$o2->id],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $activity = Activity::where('title', 'Assemblée générale annuelle')->firstOrFail();
    expect($activity->project_id)->toBeNull()
        ->and($activity->logframe_node_id)->toBeNull()
        ->and($activity->isInstitutional())->toBeTrue()
        ->and($activity->annualObjectives()->pluck('annual_objectives.id')->all())->toBe([$o2->id])
        ->and($activity->annualObjectives()->first()->pivot->organization_id)->toBe($this->org->id);
});

it('refuse un objectif d’un autre exercice et garde la ligne du cadre logique obligatoire pour un projet', function (): void {
    planUser($this->org, 'admin');
    $plan = planWithObjectives();
    $o1 = $plan->objectives()->firstOrFail();

    Livewire::test(CreateActivity::class)
        ->fillForm([
            'title' => 'Atelier de 2027',
            'planned_start' => '2027-02-10',
            'annualObjectives' => [$o1->id],
        ])
        ->call('create')
        ->assertHasFormErrors(['annualObjectives']);

    $project = Project::factory()->create(['organization_id' => $this->org->id]);

    Livewire::test(CreateActivity::class)
        ->fillForm([
            'project_id' => $project->id,
            'title' => 'Activité de projet',
            'planned_start' => '2026-05-02',
        ])
        ->call('create')
        ->assertHasFormErrors(['logframe_node_id' => 'required']);
});

it('interdit en base une ligne de cadre logique sans projet', function (): void {
    planUser($this->org, 'admin');
    $project = Project::factory()->create(['organization_id' => $this->org->id]);
    $node = LogframeNode::factory()->create(['organization_id' => $this->org->id, 'project_id' => $project->id, 'type' => LogframeNodeType::Activite]);

    expect(fn () => Activity::factory()->create([
        'organization_id' => $this->org->id,
        'project_id' => null,
        'logframe_node_id' => $node->id,
    ]))->toThrow(QueryException::class);
});

it('montre les activités de l’organisation à toute l’équipe mais n’en laisse la modification qu’à leur responsable', function (): void {
    planUser($this->org, 'admin');
    $responsible = User::factory()->create(['organization_id' => $this->org->id]);
    $activity = Activity::factory()->create([
        'organization_id' => $this->org->id,
        'project_id' => null,
        'logframe_node_id' => null,
        'title' => 'Campagne interne',
        'responsible_user_id' => $responsible->id,
    ]);

    planUser($this->org, 'agent_terrain');
    expect(ActivityResource::getEloquentQuery()->whereKey($activity->id)->exists())->toBeTrue()
        ->and(ActivityResource::canEdit($activity))->toBeFalse();

    app(PermissionRegistrar::class)->setPermissionsTeamId($this->org->id);
    $responsible->assignRole('agent_terrain');
    $this->actingAs($responsible);
    expect(ActivityResource::canEdit($activity))->toBeTrue();
});

it('construit la vue de l’année par objectif, avec les activités sans objectif à part', function (): void {
    $admin = planUser($this->org, 'admin');
    $this->withSession(validTwoFactorSession(confirmTwoFactor($admin)));
    $plan = planWithObjectives();
    $o1 = $plan->objectives()->firstOrFail();
    $project = Project::factory()->create(['organization_id' => $this->org->id, 'title' => 'Projet WASH']);
    $node = LogframeNode::factory()->create(['organization_id' => $this->org->id, 'project_id' => $project->id, 'type' => LogframeNodeType::Activite]);

    $linked = Activity::factory()->create([
        'organization_id' => $this->org->id, 'project_id' => $project->id, 'logframe_node_id' => $node->id,
        'title' => 'Formation des jeunes', 'planned_start' => '2026-02-01', 'planned_end' => '2026-04-15',
        'status' => ActivityStatus::Planifiee,
    ]);
    $linked->annualObjectives()->attach($o1->id, ['organization_id' => $this->org->id]);
    Activity::factory()->create([
        'organization_id' => $this->org->id, 'project_id' => null, 'logframe_node_id' => null,
        'title' => 'Assemblée générale', 'planned_start' => '2026-06-20', 'status' => ActivityStatus::Planifiee,
    ]);
    Activity::factory()->create([
        'organization_id' => $this->org->id, 'project_id' => null, 'logframe_node_id' => null,
        'title' => 'Hors exercice', 'planned_start' => '2027-02-01',
    ]);

    $groups = AnnualPlanBoard::groups($plan, ActivityResource::getEloquentQuery());
    $titles = fn (int $i): array => array_column($groups[$i]['rows'], 'title');

    expect($titles(0))->toBe(['Formation des jeunes'])
        ->and($groups[0]['rows'][0]['tone'])->toBe('planned')
        ->and($groups[0]['rows'][0]['cells'])->toBe([false, true, true, true, false, false, false, false, false, false, false, false])
        ->and($titles(1))->toBe([])
        ->and($titles(2))->toBe(['Assemblée générale']);

    $onlyOrg = AnnualPlanBoard::groups($plan, ActivityResource::getEloquentQuery(), AnnualPlanBoard::ORGANIZATION);
    expect(array_column($onlyOrg[0]['rows'], 'title'))->toBe([]);

    $q2 = AnnualPlanBoard::groups($plan, ActivityResource::getEloquentQuery(), quarter: 2);
    expect(count($q2[0]['rows'][0]['cells']))->toBe(3)
        ->and(array_column($q2[2]['rows'], 'title'))->toBe(['Assemblée générale']);

    $this->get('/app/ablogui/annual-plans/'.$plan->id.'/annee')
        ->assertSuccessful()
        ->assertSee('Formation des jeunes')
        ->assertSee('Activités rattachées à aucun objectif')
        ->assertDontSee('Hors exercice');

    $this->get('/app/ablogui/annual-plans/'.$plan->id)
        ->assertSuccessful()
        ->assertSee('Mettre à jour')
        ->assertDontSee('wire:model="data.', false);
});

it('ne propose jamais les objectifs d’une autre organisation', function (): void {
    $other = Organization::factory()->create(['slug' => 'autre']);
    app(TenantContext::class)->runFor($other->id, function (): void {
        planWithObjectives();
    });

    planUser($this->org, 'admin');
    $mine = planWithObjectives();

    expect(array_keys(ActivityForm::objectiveOptions('2026-05-01')))
        ->toEqualCanonicalizing($mine->objectives()->pluck('id')->all());
});

it('garde les objectifs encore valables quand on duplique une activité en série', function (): void {
    planUser($this->org, 'admin');
    $plan = planWithObjectives();
    $o1 = $plan->objectives()->firstOrFail();
    $activity = Activity::factory()->create([
        'organization_id' => $this->org->id, 'project_id' => null, 'logframe_node_id' => null,
        'title' => 'Réunion d’équipe', 'planned_start' => '2026-11-20', 'planned_end' => null,
    ]);
    $activity->annualObjectives()->attach($o1->id, ['organization_id' => $this->org->id]);

    DuplicateActivitySeries::handle($activity, 'monthly', 2);

    $copies = Activity::where('title', 'Réunion d’équipe')->whereKeyNot($activity->id)->orderBy('planned_start')->get();
    expect($copies)->toHaveCount(2)
        ->and($copies[0]->annualObjectives()->pluck('annual_objectives.id')->all())->toBe([$o1->id])
        ->and($copies[1]->annualObjectives()->count())->toBe(0);
});
