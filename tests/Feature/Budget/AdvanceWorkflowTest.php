<?php

declare(strict_types=1);

use App\Actions\Advances\AdvanceWorkflow;
use App\Actions\Advances\RemindOverdueAdvances;
use App\Actions\Expenses\ExpenseWorkflow;
use App\Enums\AdvanceStatus;
use App\Enums\ExpensePaymentMethod;
use App\Enums\ExpenseStatus;
use App\Filament\App\Resources\Advances\AdvanceResource;
use App\Filament\App\Resources\Advances\Pages\CreateAdvance;
use App\Filament\App\Resources\Advances\Pages\ViewAdvance;
use App\Models\Advance;
use App\Models\AdvanceSettlement;
use App\Models\BudgetLine;
use App\Models\ExpensePayment;
use App\Models\Organization;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\User;
use App\Support\ProjectFinance;
use App\Tenancy\TenantContext;
use Database\Seeders\RolesSeeder;
use Filament\Facades\Filament;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;

/**
 * Avances aux agents, version simple du MVP 1 (CDC v2.5 §6.6, RM-10, RM-11).
 */
function advanceUser(Organization $org, string $role): User
{
    app(PermissionRegistrar::class)->setPermissionsTeamId($org->id);
    $user = User::factory()->create(['organization_id' => $org->id]);
    $user->assignRole($role);

    return $user;
}

function actAsForAdvance(User $user, Organization $org): void
{
    app(PermissionRegistrar::class)->setPermissionsTeamId($org->id);
    Filament::setCurrentPanel(Filament::getPanel('app'));
    test()->actingAs($user);
    Filament::setTenant($org);
    app(TenantContext::class)->set($org->id);
}

beforeEach(function (): void {
    $this->seed(RolesSeeder::class);
    $this->org = Organization::factory()->create(['name' => 'ABLOGUI']);
    app(TenantContext::class)->set($this->org->id);

    $this->project = Project::factory()->create(['organization_id' => $this->org->id]);
    $this->line = BudgetLine::factory()->create(['organization_id' => $this->org->id, 'project_id' => $this->project->id, 'amount_gnf' => 50_000_000]);

    $this->agent = advanceUser($this->org, 'agent_terrain');
    $this->chef = advanceUser($this->org, 'chef_projet');
    $this->financier = advanceUser($this->org, 'responsable_financier');
    $this->admin = advanceUser($this->org, 'admin');
    ProjectMember::create(['project_id' => $this->project->id, 'user_id' => $this->agent->id]);
    ProjectMember::create(['project_id' => $this->project->id, 'user_id' => $this->chef->id]);

    $this->advance = fn (int $amount = 2_000_000): Advance => Advance::create([
        'organization_id' => $this->org->id,
        'project_id' => $this->project->id,
        'beneficiary_id' => $this->agent->id,
        'requested_by' => $this->agent->id,
        'purpose' => 'Mission de formation à Kankan',
        'amount_requested_gnf' => $amount,
    ]);

    $this->disbursed = function (int $amount = 2_000_000): Advance {
        $advance = ($this->advance)($amount);
        AdvanceWorkflow::validate($advance, $this->chef);
        AdvanceWorkflow::disburse($advance, $this->financier, $amount, now(), ExpensePaymentMethod::Especes);

        return $advance->refresh();
    };

    $this->justify = fn (Advance $advance, int $amount, ?User $by = null) => AdvanceWorkflow::submitJustification($advance, $by ?? $this->agent, [
        'budget_line_id' => $this->line->id,
        'label' => 'Hébergement',
        'amount_gnf' => $amount,
        'spent_on' => now()->toDateString(),
    ]);
});

it('suit l’exemple du cahier : 2 000 000 versés, 1 500 000 justifiés, chaque flux compté une fois (RM-11)', function (): void {
    $advance = ($this->disbursed)(2_000_000);

    // Une avance versée n'est pas une dépense.
    expect($this->line->spent())->toBe(0)
        ->and(ProjectFinance::for($this->project->id))->toMatchArray([
            'realise' => 0,
            'avances_a_justifier' => 2_000_000,
            'tresorerie_decaissee' => 2_000_000,
        ]);

    $expense = ($this->justify)($advance, 1_500_000);
    expect($expense->status)->toBe(ExpenseStatus::Demandee)
        ->and($advance->pendingJustificationsAmount())->toBe(1_500_000);

    ExpenseWorkflow::validate($expense, $this->financier);

    $advance->refresh();
    expect($advance->justifiedAmount())->toBe(1_500_000)
        ->and($advance->remainingToJustify())->toBe(500_000)
        ->and($expense->refresh()->paidAmount())->toBe(1_500_000)
        ->and($expense->remainingToPay())->toBe(0)
        // Réglée par imputation, sans paiement constaté.
        ->and(ExpensePayment::query()->count())->toBe(0)
        ->and(AdvanceSettlement::query()->count())->toBe(1)
        ->and(ProjectFinance::for($this->project->id))->toBe([
            'realise' => 1_500_000,
            'paye' => 1_500_000,
            'reste_a_payer' => 0,
            'avances_a_justifier' => 500_000,
            'tresorerie_decaissee' => 2_000_000,
        ]);

    // Le reliquat est remboursé, puis l'avance est clôturée.
    expect(AdvanceWorkflow::whyCannotClose($this->financier, $advance))->toContain('500 000');
    AdvanceWorkflow::refund($advance, $this->financier, 500_000, now(), 'REC-12');
    AdvanceWorkflow::close($advance->refresh(), $this->financier);

    expect($advance->refresh()->status)->toBe(AdvanceStatus::Cloturee)
        ->and(ProjectFinance::for($this->project->id)['tresorerie_decaissee'])->toBe(1_500_000)
        ->and(ProjectFinance::for($this->project->id)['avances_a_justifier'])->toBe(0);
});

it('refuse que le demandeur ou le bénéficiaire valide l’avance', function (): void {
    $advance = ($this->advance)();
    expect(AdvanceWorkflow::canDecide($this->agent, $advance))->toBeFalse();

    // Le financier qui demande une avance pour lui-même ne la valide pas.
    $own = Advance::create([
        'organization_id' => $this->org->id, 'project_id' => $this->project->id,
        'beneficiary_id' => $this->financier->id, 'requested_by' => $this->admin->id,
        'purpose' => 'Achat urgent', 'amount_requested_gnf' => 100_000,
    ]);
    expect(AdvanceWorkflow::canDecide($this->financier, $own))->toBeFalse()
        ->and(AdvanceWorkflow::canDecide($this->admin, $own))->toBeFalse()
        ->and(AdvanceWorkflow::canDecide($this->chef, $own))->toBeTrue();

    // Verrou en base aussi.
    expect(fn () => DB::table('advances')->where('id', $own->id)->update(['decided_by' => $this->financier->id]))
        ->toThrow(QueryException::class);
});

it('fait accepter la justification par le financier, jamais par le bénéficiaire', function (): void {
    // L'avance va au responsable financier lui-même.
    $advance = Advance::create([
        'organization_id' => $this->org->id, 'project_id' => $this->project->id,
        'beneficiary_id' => $this->financier->id, 'requested_by' => $this->financier->id,
        'purpose' => 'Déplacement', 'amount_requested_gnf' => 1_000_000,
    ]);
    AdvanceWorkflow::validate($advance, $this->chef);
    AdvanceWorkflow::disburse($advance, $this->admin, 1_000_000, now(), ExpensePaymentMethod::Especes);
    $expense = ($this->justify)($advance->refresh(), 400_000, $this->financier);

    $second = advanceUser($this->org, 'responsable_financier');

    expect(ExpenseWorkflow::canDecide($this->financier, $expense))->toBeFalse()
        // Le chef de projet ne l'accepte pas non plus : c'est le rôle du financier.
        ->and(ExpenseWorkflow::canDecide($this->chef, $expense))->toBeFalse()
        ->and(ExpenseWorkflow::canDecide($second, $expense))->toBeTrue();
});

it('impute au plus le reste à justifier ; le surplus reste à payer directement', function (): void {
    $advance = ($this->disbursed)(1_000_000);
    $expense = ($this->justify)($advance, 1_300_000);
    ExpenseWorkflow::validate($expense, $this->financier);

    $expense->refresh();
    expect($expense->settledAmount())->toBe(1_000_000)
        ->and($expense->remainingToPay())->toBe(300_000)
        ->and($advance->refresh()->remainingToJustify())->toBe(0);

    ExpenseWorkflow::recordPayment($expense, $this->financier, 300_000, now(), ExpensePaymentMethod::Virement);
    expect(ProjectFinance::for($this->project->id))->toMatchArray([
        'realise' => 1_300_000,
        'paye' => 1_300_000,
        'tresorerie_decaissee' => 1_300_000,
    ]);
});

it('ne clôture pas tant qu’une justification attend, et borne le remboursement', function (): void {
    $advance = ($this->disbursed)(1_000_000);
    $expense = ($this->justify)($advance, 1_000_000);

    expect(AdvanceWorkflow::whyCannotClose($this->financier, $advance))->toContain('attendent');
    expect(fn () => AdvanceWorkflow::refund($advance, $this->financier, 1_200_000, now()))->toThrow(ValidationException::class);
    expect(fn () => AdvanceWorkflow::refund($advance, $this->agent, 100_000, now()))->toThrow(ValidationException::class);

    ExpenseWorkflow::validate($expense, $this->financier);
    expect(AdvanceWorkflow::whyCannotClose($this->financier, $advance->refresh()))->toBeNull();
});

it('ne verse qu’une avance validée, par le service financier', function (): void {
    $advance = ($this->advance)();

    expect(fn () => AdvanceWorkflow::disburse($advance, $this->financier, 2_000_000, now(), ExpensePaymentMethod::Especes))
        ->toThrow(ValidationException::class);

    AdvanceWorkflow::validate($advance, $this->chef);
    expect(AdvanceWorkflow::canDisburse($this->chef, $advance))->toBeFalse();
    expect(fn () => AdvanceWorkflow::disburse($advance, $this->financier, 2_500_000, now(), ExpensePaymentMethod::Especes))
        ->toThrow(ValidationException::class);

    AdvanceWorkflow::disburse($advance, $this->financier, 2_000_000, '2026-12-01', ExpensePaymentMethod::MobileMoney, 'OM-1');
    expect($advance->refresh()->justify_by->toDateString())->toBe('2026-12-31')
        ->and($this->agent->notifications()->where('data->title', 'Avance versée')->exists())->toBeTrue();
});

it('relance une seule fois une avance non justifiée dans le délai', function (): void {
    $this->org->update(['settings' => ['finance' => ['advance_justification_days' => 10]]]);
    $advance = ($this->advance)();
    AdvanceWorkflow::validate($advance, $this->chef);
    AdvanceWorkflow::disburse($advance, $this->financier, 2_000_000, now()->subDays(15), ExpensePaymentMethod::Especes);

    expect($advance->refresh()->isOverdue())->toBeTrue();

    app(TenantContext::class)->set(null);
    $sent = (new RemindOverdueAdvances)->handle();
    expect($sent)->toBe(3) // financier, admin, agent
        ->and($this->agent->notifications()->where('data->title', 'Avance à justifier en retard')->count())->toBe(1);

    expect((new RemindOverdueAdvances)->handle())->toBe(0);
});

it('déroule le parcours dans les écrans : demande, validation, versement, justification avec pièce', function (): void {
    actAsForAdvance($this->agent, $this->org);
    $form = [
        'project_id' => $this->project->id,
        'purpose' => 'Collecte de données à Siguiri',
        'amount_requested_gnf' => 800_000,
    ];

    // Un agent ne demande une avance que pour lui-même.
    Livewire::test(CreateAdvance::class)
        ->fillForm([...$form, 'beneficiary_id' => $this->chef->id])
        ->call('create')
        ->assertHasFormErrors(['beneficiary_id']);

    Livewire::test(CreateAdvance::class)
        ->fillForm($form)
        ->call('create')
        ->assertHasNoFormErrors();

    $advance = Advance::query()->where('purpose', 'Collecte de données à Siguiri')->firstOrFail();
    expect($advance->beneficiary_id)->toBe($this->agent->id)
        ->and($this->chef->notifications()->where('data->title', 'Avance à valider')->exists())->toBeTrue();

    actAsForAdvance($this->chef, $this->org);
    Livewire::test(ViewAdvance::class, ['record' => $advance->getRouteKey()])
        ->assertActionHidden('disburseAdvance')
        ->callAction('validateAdvance')
        ->assertHasNoActionErrors();

    actAsForAdvance($this->financier, $this->org);
    Livewire::test(ViewAdvance::class, ['record' => $advance->getRouteKey()])
        ->callAction('disburseAdvance', data: ['amount_gnf' => 800_000, 'disbursed_on' => now()->toDateString(), 'method' => 'especes'])
        ->assertHasNoActionErrors();

    actAsForAdvance($this->agent, $this->org);
    Livewire::test(ViewAdvance::class, ['record' => $advance->getRouteKey()])
        ->assertActionHidden('refundAdvance')
        ->callAction('justifyAdvance', data: [
            'label' => 'Transport Siguiri',
            'amount_gnf' => 600_000,
            'spent_on' => now()->toDateString(),
            'budget_line_id' => $this->line->id,
            'justificatif' => UploadedFile::fake()->createWithContent('recu.pdf', "%PDF-1.4\n%%EOF"),
        ])
        ->assertHasNoActionErrors();

    $expense = $advance->justifications()->firstOrFail();
    expect($expense->getFirstMedia('justificatif'))->not->toBeNull()
        ->and($expense->getFirstMedia('justificatif')->disk)->toBe('local')
        ->and($expense->recorded_by)->toBe($this->agent->id);
});

it('cloisonne les avances par personne et par organisation', function (): void {
    $mine = ($this->advance)();
    $other = Project::factory()->create(['organization_id' => $this->org->id]);
    $hidden = Advance::create([
        'organization_id' => $this->org->id, 'project_id' => $other->id,
        'beneficiary_id' => $this->financier->id, 'requested_by' => $this->financier->id,
        'purpose' => 'Autre projet', 'amount_requested_gnf' => 1,
    ]);

    actAsForAdvance($this->agent, $this->org);
    expect(AdvanceResource::getEloquentQuery()->pluck('id')->all())->toContain($mine->id)->not->toContain($hidden->id);

    $otherOrg = Organization::factory()->create();
    app(TenantContext::class)->set($otherOrg->id);
    expect(Advance::query()->count())->toBe(0);
});
