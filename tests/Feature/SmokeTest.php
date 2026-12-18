<?php

declare(strict_types=1);

use App\Models\Activity;
use App\Models\Beneficiary;
use App\Models\BudgetLine;
use App\Models\Donor;
use App\Models\Expense;
use App\Models\GeoUnit;
use App\Models\Indicator;
use App\Models\Locality;
use App\Models\Organization;
use App\Models\Project;
use App\Models\ResultFramework;
use App\Models\Sector;
use App\Models\Tag;
use App\Models\Task;
use App\Models\TeamMember;
use App\Models\User;
use App\Tenancy\TenantContext;
use Database\Seeders\NationalReferentialsSeeder;
use Database\Seeders\RolesSeeder;
use Filament\Facades\Filament;
use Spatie\Permission\PermissionRegistrar;

/*
|--------------------------------------------------------------------------
| Smoke test : chaque page du panel OSC se charge sans erreur (200) pour un
| admin, avec un jeu de données minimal. Détecte les erreurs de rendu (500).
|--------------------------------------------------------------------------
*/

beforeEach(function (): void {
    // On teste le rendu des pages, pas la 2FA : désactiver le blocage 2FA admin.
    config(['kdiosc.enforce_admin_two_factor' => false]);

    $this->seed(RolesSeeder::class);
    $this->seed(NationalReferentialsSeeder::class);

    $this->org = Organization::factory()->create(['name' => 'ABLOGUI', 'slug' => 'ablogui']);

    app(PermissionRegistrar::class)->setPermissionsTeamId($this->org->id);
    $this->admin = User::factory()->create(['organization_id' => $this->org->id, 'email' => 'admin@ablogui.test']);
    $this->admin->assignRole('admin');

    app(TenantContext::class)->set($this->org->id);

    // Données minimales pour exercer les pages (projet + indicateur + ligne budgétaire).
    $project = Project::factory()->create(['organization_id' => $this->org->id]);
    Indicator::factory()->create(['organization_id' => $this->org->id, 'project_id' => $project->id]);
    BudgetLine::factory()->create(['organization_id' => $this->org->id, 'project_id' => $project->id]);

    Filament::setCurrentPanel(Filament::getPanel('app'));
});

$pages = [
    '', 'projects', 'projects/create', 'portfolio',
    'activities', 'activities/create', 'project-gantt', 'activity-calendar', 'interventions-map',
    'task-board', 'my-tasks', 'tasks', 'tasks/create',
    'indicators', 'indicators/create', 'indicator-progress', 'result-frameworks', 'result-frameworks/create',
    'beneficiaries', 'beneficiaries/create', 'reports',
    'budget-lines', 'budget-lines/create', 'expenses', 'expenses/create', 'budget-tracking',
    'tags', 'sectors', 'donors', 'users', 'team-members', 'localities', 'audit-logs', 'billing',
];

it('charge la page OSC sans erreur', function (string $path): void {
    $url = '/app/'.$this->org->slug.($path === '' ? '' : '/'.$path);

    $this->actingAs($this->admin)->get($url)->assertSuccessful();
})->with($pages);

it('charge chaque fiche en lecture seule, avec le bouton « Mettre à jour »', function (): void {
    $project = Project::query()->firstOrFail();
    $line = BudgetLine::query()->firstOrFail();
    $activity = Activity::factory()->create(['organization_id' => $this->org->id, 'project_id' => $project->id]);
    $task = Task::factory()->create(['organization_id' => $this->org->id, 'project_id' => $project->id, 'activity_id' => $activity->id]);
    // Une demande encore à valider : c'est elle qui se corrige (« Mettre à jour »).
    $expense = Expense::factory()->pending()->create([
        'recorded_by' => $this->admin->id,
        'organization_id' => $this->org->id,
        'project_id' => $project->id,
        'budget_line_id' => $line->id,
        'activity_id' => $activity->id,
    ]);
    $indicator = Indicator::query()->firstOrFail();

    $base = '/app/'.$this->org->slug;
    foreach ([
        "projects/{$project->id}" => $project->title,
        "activities/{$activity->id}" => $activity->title,
        "tasks/{$task->id}" => $task->title,
        "expenses/{$expense->id}" => $expense->label,
        "indicators/{$indicator->id}" => $indicator->label,
    ] as $path => $title) {
        $this->actingAs($this->admin)->get("{$base}/{$path}")
            ->assertSuccessful()
            ->assertSee($title)
            ->assertSee('Mettre à jour')
            ->assertDontSee('wire:model="data.', false);
    }
});

it('ouvre aussi les fiches des référentiels, budget et cadres en lecture seule', function (): void {
    $project = Project::query()->firstOrFail();
    $line = BudgetLine::query()->firstOrFail();
    $geo = GeoUnit::create(['pcode' => 'GN-SMOKE', 'level' => 3, 'name' => 'Commune test']);

    $records = [
        'sectors' => [Sector::create(['name' => 'Santé communautaire']), 'Santé communautaire'],
        'donors' => [Donor::create(['name' => 'Fondation Test', 'type' => 'foundation']), 'Fondation Test'],
        'team-members' => [TeamMember::create(['full_name' => 'Mariama Diallo']), 'Mariama Diallo'],
        'beneficiaries' => [Beneficiary::create(['code' => 'BEN-0001']), 'BEN-0001'],
        'tags' => [Tag::create(['name' => 'Urgent']), 'Urgent'],
        'budget-lines' => [$line, $line->label],
        'localities' => [Locality::create(['geo_unit_id' => $geo->id, 'name' => 'Village test']), 'Village test'],
        'result-frameworks' => [ResultFramework::create(['project_id' => $project->id, 'name' => 'Cadre bailleur test']), 'Cadre bailleur test'],
    ];

    foreach ($records as $path => [$record, $title]) {
        $this->actingAs($this->admin)->get('/app/'.$this->org->slug."/{$path}/{$record->getKey()}")
            ->assertSuccessful()
            ->assertSee($title)
            ->assertSee('Mettre à jour')
            ->assertDontSee('wire:model="data.', false);
    }
});
