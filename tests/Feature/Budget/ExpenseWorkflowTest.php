<?php

declare(strict_types=1);

use App\Actions\Expenses\ExpenseWorkflow;
use App\Enums\ExpensePaymentMethod;
use App\Enums\ExpenseStatus;
use App\Filament\App\Resources\Expenses\ExpenseResource;
use App\Filament\App\Resources\Expenses\Pages\ListExpenses;
use App\Filament\App\Resources\Expenses\Pages\ViewExpense;
use App\Models\BudgetLine;
use App\Models\Expense;
use App\Models\ExpensePayment;
use App\Models\Organization;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\User;
use App\Tenancy\TenantContext;
use Database\Seeders\RolesSeeder;
use Filament\Facades\Filament;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;

/**
 * Circuit d'une dépense MVP 1 (CDC v2.5 §6.6) : demande, validation par une
 * autre personne (RM-10), paiements constatés y compris partiels.
 */
function expenseUser(Organization $org, string $role): User
{
    app(PermissionRegistrar::class)->setPermissionsTeamId($org->id);
    $user = User::factory()->create(['organization_id' => $org->id]);
    $user->assignRole($role);

    return $user;
}

function actAsForExpense(User $user, Organization $org): void
{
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
    $this->line = BudgetLine::factory()->create(['organization_id' => $this->org->id, 'project_id' => $this->project->id, 'amount' => 10_000_000]);

    $this->agent = expenseUser($this->org, 'agent_terrain');
    $this->chef = expenseUser($this->org, 'chef_projet');
    $this->financier = expenseUser($this->org, 'responsable_financier');
    $this->admin = expenseUser($this->org, 'admin');
    ProjectMember::create(['project_id' => $this->project->id, 'user_id' => $this->agent->id]);
    ProjectMember::create(['project_id' => $this->project->id, 'user_id' => $this->chef->id]);

    $this->request = fn (User $by, int $amount = 2_000_000): Expense => Expense::factory()->pending()->create([
        'organization_id' => $this->org->id,
        'project_id' => $this->project->id,
        'budget_line_id' => $this->line->id,
        'amount' => $amount,
        'recorded_by' => $by->id,
    ]);
});

it('refuse que le demandeur valide sa propre dépense (RM-10)', function (): void {
    $expense = ($this->request)($this->financier);

    expect(ExpenseWorkflow::canDecide($this->financier, $expense))->toBeFalse()
        ->and(ExpenseWorkflow::whyCannotDecide($this->financier, $expense))->toContain('une autre personne');
    expect(fn () => ExpenseWorkflow::validate($expense, $this->financier))->toThrow(ValidationException::class);

    // Même l'admin ne valide pas ce qu'il a demandé.
    $own = ($this->request)($this->admin);
    expect(fn () => ExpenseWorkflow::validate($own, $this->admin))->toThrow(ValidationException::class);

    // Dans l'écran, le bouton n'apparaît pas pour le demandeur.
    actAsForExpense($this->financier, $this->org);
    Livewire::test(ViewExpense::class, ['record' => $expense->getRouteKey()])
        ->assertActionHidden('validateExpense')
        ->assertActionHidden('rejectExpense');

    expect($expense->refresh()->status)->toBe(ExpenseStatus::Demandee);
});

it('verrouille aussi RM-10 dans la base de données', function (): void {
    $expense = ($this->request)($this->agent);

    expect(fn () => DB::table('expenses')->where('id', $expense->id)->update(['decided_by' => $this->agent->id]))
        ->toThrow(QueryException::class);
});

it('fait valider par le chef de projet du projet ou le responsable financier', function (): void {
    $expense = ($this->request)($this->agent);

    expect(ExpenseWorkflow::canDecide($this->chef, $expense))->toBeTrue()
        ->and(ExpenseWorkflow::canDecide($this->financier, $expense))->toBeTrue()
        ->and(ExpenseWorkflow::canDecide($this->agent, $expense))->toBeFalse();

    // Un chef de projet qui n'est pas membre de ce projet ne valide pas.
    $otherChef = expenseUser($this->org, 'chef_projet');
    expect(ExpenseWorkflow::canDecide($otherChef, $expense))->toBeFalse();

    expect($this->line->spent())->toBe(0);

    actAsForExpense($this->chef, $this->org);
    Livewire::test(ViewExpense::class, ['record' => $expense->getRouteKey()])
        ->callAction('validateExpense')
        ->assertHasNoActionErrors();

    $expense->refresh();
    expect($expense->status)->toBe(ExpenseStatus::Validee)
        ->and($expense->decided_by)->toBe($this->chef->id)
        ->and($this->line->spent())->toBe(2_000_000)
        ->and($this->agent->notifications()->where('data->title', 'Dépense validée')->exists())->toBeTrue();

    // Une dépense traitée ne se redécide pas.
    expect(fn () => ExpenseWorkflow::reject($expense, $this->financier, 'Trop tard'))->toThrow(ValidationException::class);
});

it('réserve la validation à la direction au-delà du seuil', function (): void {
    $this->org->update(['settings' => ['finance' => ['validation_threshold' => 5_000_000]]]);
    $big = ($this->request)($this->agent, 8_000_000);
    $small = ($this->request)($this->agent, 1_000_000);

    expect(ExpenseWorkflow::canDecide($this->chef, $big))->toBeFalse()
        ->and(ExpenseWorkflow::canDecide($this->financier, $big))->toBeFalse()
        ->and(ExpenseWorkflow::canDecide($this->admin, $big))->toBeTrue()
        ->and(ExpenseWorkflow::canDecide($this->financier, $small))->toBeTrue();
});

it('exige un motif pour refuser, et le refus ne compte pas dans le budget', function (): void {
    $expense = ($this->request)($this->agent);
    actAsForExpense($this->financier, $this->org);

    Livewire::test(ViewExpense::class, ['record' => $expense->getRouteKey()])
        ->callAction('rejectExpense', data: ['reason' => ''])
        ->assertHasActionErrors(['reason' => 'required']);

    Livewire::test(ViewExpense::class, ['record' => $expense->getRouteKey()])
        ->callAction('rejectExpense', data: ['reason' => 'Facture illisible'])
        ->assertHasNoActionErrors();

    $expense->refresh();
    expect($expense->status)->toBe(ExpenseStatus::Rejetee)
        ->and($expense->rejection_reason)->toBe('Facture illisible')
        ->and($this->line->spent())->toBe(0)
        ->and($this->agent->notifications()->where('data->title', 'Dépense refusée')->exists())->toBeTrue();
});

it('prévient les personnes qui peuvent valider, pas le demandeur', function (): void {
    $expense = ($this->request)($this->agent);

    ExpenseWorkflow::notifyValidators($expense);

    expect($this->chef->notifications()->count())->toBe(1)
        ->and($this->financier->notifications()->count())->toBe(1)
        ->and($this->admin->notifications()->count())->toBe(1)
        ->and($this->agent->notifications()->count())->toBe(0);
});

it('constate des paiements partiels sans jamais dépasser le montant', function (): void {
    $expense = ($this->request)($this->agent);

    // Pas de paiement tant que la dépense n'est pas validée.
    expect(fn () => ExpenseWorkflow::recordPayment($expense, $this->financier, 500_000, now(), ExpensePaymentMethod::Especes))
        ->toThrow(ValidationException::class);

    ExpenseWorkflow::validate($expense, $this->chef);

    actAsForExpense($this->financier, $this->org);
    Livewire::test(ViewExpense::class, ['record' => $expense->getRouteKey()])
        ->callAction('recordPayment', data: [
            'amount' => 1_200_000,
            'paid_on' => now()->toDateString(),
            'method' => ExpensePaymentMethod::Cheque->value,
            'reference' => 'CHQ-0042',
        ])
        ->assertHasNoActionErrors()
        ->assertRedirect(ExpenseResource::getUrl('view', ['record' => $expense], panel: 'app', tenant: $this->org));

    // La fiche rechargée montre le paiement.
    Livewire::test(ViewExpense::class, ['record' => $expense->getRouteKey()])
        ->assertSee('CHQ-0042');

    $expense->refresh();
    expect($expense->paidAmount())->toBe(1_200_000)
        ->and($expense->remainingToPay())->toBe(800_000)
        ->and($this->line->paid())->toBe(1_200_000)
        ->and($this->line->remainingToPay())->toBe(800_000);

    // Trop payé : refusé.
    expect(fn () => ExpenseWorkflow::recordPayment($expense, $this->financier, 900_000, now(), ExpensePaymentMethod::Virement))
        ->toThrow(ValidationException::class);

    ExpenseWorkflow::recordPayment($expense, $this->financier, 800_000, now(), ExpensePaymentMethod::MobileMoney, 'OM-77');
    $expense->refresh();
    expect($expense->remainingToPay())->toBe(0)
        ->and($expense->payments()->count())->toBe(2);

    // Entièrement payée : le bouton disparaît.
    Livewire::test(ViewExpense::class, ['record' => $expense->getRouteKey()])
        ->assertActionHidden('recordPayment');

    // Seul le responsable financier (ou l'admin) constate un paiement.
    $other = ($this->request)($this->agent);
    ExpenseWorkflow::validate($other, $this->financier);
    expect(ExpenseWorkflow::canRecordPayment($this->chef, $other))->toBeFalse();
    expect(fn () => ExpenseWorkflow::recordPayment($other, $this->chef, 100, now(), ExpensePaymentMethod::Especes))
        ->toThrow(ValidationException::class);
});

it('ne montre à un agent que ses demandes et celles de ses projets', function (): void {
    $mine = ($this->request)($this->agent);
    $otherProject = Project::factory()->create(['organization_id' => $this->org->id]);
    $otherLine = BudgetLine::factory()->create(['organization_id' => $this->org->id, 'project_id' => $otherProject->id]);
    $hidden = Expense::factory()->create(['organization_id' => $this->org->id, 'project_id' => $otherProject->id, 'budget_line_id' => $otherLine->id, 'recorded_by' => $this->financier->id]);

    actAsForExpense($this->agent, $this->org);
    expect(ExpenseResource::getEloquentQuery()->pluck('id')->all())->toContain($mine->id)->not->toContain($hidden->id);

    // Il corrige sa demande tant qu'elle n'est pas traitée, plus après.
    expect(ExpenseResource::canEdit($mine))->toBeTrue();
    ExpenseWorkflow::validate($mine, $this->chef);
    expect(ExpenseResource::canEdit($mine->refresh()))->toBeFalse();

    actAsForExpense($this->financier, $this->org);
    expect(ExpenseResource::getEloquentQuery()->pluck('id')->all())->toContain($hidden->id);
});

it('range les dépenses par onglets : à valider, à payer, refusées', function (): void {
    $pending = ($this->request)($this->agent);
    $toPay = ($this->request)($this->agent);
    ExpenseWorkflow::validate($toPay, $this->chef);
    $paid = ($this->request)($this->agent, 300_000);
    ExpenseWorkflow::validate($paid, $this->chef);
    ExpenseWorkflow::recordPayment($paid, $this->financier, 300_000, now(), ExpensePaymentMethod::Virement);

    actAsForExpense($this->financier, $this->org);
    Livewire::test(ListExpenses::class)
        ->set('activeTab', 'pending')
        ->assertCanSeeTableRecords([$pending])
        ->assertCanNotSeeTableRecords([$toPay, $paid])
        ->set('activeTab', 'unpaid')
        ->assertCanSeeTableRecords([$toPay])
        ->assertCanNotSeeTableRecords([$pending, $paid]);
});

it('isole les paiements par organisation', function (): void {
    $expense = ($this->request)($this->agent);
    ExpenseWorkflow::validate($expense, $this->chef);
    $payment = ExpenseWorkflow::recordPayment($expense, $this->financier, 100_000, now(), ExpensePaymentMethod::Especes);

    expect($payment->organization_id)->toBe($this->org->id);

    $other = Organization::factory()->create();
    app(TenantContext::class)->set($other->id);
    expect(ExpensePayment::query()->count())->toBe(0);
});
