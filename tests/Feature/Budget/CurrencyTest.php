<?php

declare(strict_types=1);

use App\Actions\Advances\AdvanceWorkflow;
use App\Actions\Expenses\ExpenseWorkflow;
use App\Enums\ExpensePaymentMethod;
use App\Enums\RateMethod;
use App\Enums\RateSource;
use App\Filament\App\Resources\Expenses\Pages\CreateExpense;
use App\Models\Advance;
use App\Models\BudgetLine;
use App\Models\ExchangeRate;
use App\Models\Expense;
use App\Models\FundTransfer;
use App\Models\Organization;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\User;
use App\Support\Conversion;
use App\Support\Money;
use App\Support\ProjectFinance;
use App\Tenancy\TenantContext;
use Database\Seeders\RolesSeeder;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;

/**
 * Multi-devises (CDC v2.5 §6.6, RM-09) : budget dans la devise du bailleur,
 * opérations en devise d'origine, taux figé à la date de l'opération.
 */
function currencyUser(Organization $org, string $role): User
{
    app(PermissionRegistrar::class)->setPermissionsTeamId($org->id);
    $user = User::factory()->create(['organization_id' => $org->id]);
    $user->assignRole($role);

    return $user;
}

function actAsForCurrency(User $user, Organization $org): void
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

    // Projet financé en euros : budget de 10 000,00 EUR.
    $this->project = Project::factory()->create([
        'organization_id' => $this->org->id,
        'currency' => 'EUR',
        'rate_method' => RateMethod::Transfert,
    ]);
    $this->line = BudgetLine::factory()->create([
        'organization_id' => $this->org->id,
        'project_id' => $this->project->id,
        'amount' => 1_000_000,
    ]);

    $this->financier = currencyUser($this->org, 'responsable_financier');
    $this->chef = currencyUser($this->org, 'chef_projet');
    $this->agent = currencyUser($this->org, 'agent_terrain');
    ProjectMember::create(['project_id' => $this->project->id, 'user_id' => $this->agent->id]);
    ProjectMember::create(['project_id' => $this->project->id, 'user_id' => $this->chef->id]);

    // 10 000 EUR envoyés, 95 000 000 GNF crédités : 1 EUR = 9 500 GNF.
    $this->transfer = fn (string $on = '2026-12-01'): FundTransfer => FundTransfer::create([
        'organization_id' => $this->org->id,
        'project_id' => $this->project->id,
        'received_on' => $on,
        'amount' => 1_000_000,
        'local_currency' => 'GNF',
        'local_amount' => 95_000_000,
        'reference' => 'AVIS-001',
    ]);
});

it('convertit selon les décimales de chaque devise', function (): void {
    expect(Money::toMinor('1 250,50', 'EUR'))->toBe(125_050)
        ->and(Money::toMinor(950_000, 'GNF'))->toBe(950_000)
        ->and(Money::toMajor(125_050, 'EUR'))->toBe(1250.5)
        ->and(Money::convert(950_000, 'GNF', 'EUR', 1 / 9500))->toBe(10_000)
        ->and(Money::format(125_050, 'EUR'))->toContain('1 250,50');
});

it('fige le taux du dernier transfert reçu, méthode par défaut', function (): void {
    ($this->transfer)();

    $frozen = Conversion::freeze($this->project, 'GNF', 950_000, '2026-12-10');

    expect($frozen['amount'])->toBe(10_000)
        ->and($frozen['rate_source'])->toBe(RateSource::Transfert)
        ->and($frozen['rate_date'])->toBe('2026-12-01');

    // Un transfert postérieur à la dépense n'est pas pris.
    expect(fn () => Conversion::freeze($this->project, 'GNF', 950_000, '2026-11-20'))
        ->toThrow(ValidationException::class);
});

it('fige le taux mensuel de référence quand le projet le demande, dans les deux sens', function (): void {
    $this->project->update(['rate_method' => RateMethod::Reference]);
    ExchangeRate::create([
        'organization_id' => $this->org->id,
        'month' => '2026-12-01',
        'base_currency' => 'EUR',
        'quote_currency' => 'GNF',
        'rate' => 10_000,
        'source' => 'BCRG',
    ]);

    $frozen = Conversion::freeze($this->project->refresh(), 'GNF', 1_000_000, '2026-12-15');

    expect($frozen['amount'])->toBe(10_000)
        ->and($frozen['rate_source'])->toBe(RateSource::Reference);

    // Pas de taux pour un autre mois.
    expect(fn () => Conversion::freeze($this->project, 'GNF', 1_000_000, '2027-01-05'))
        ->toThrow(ValidationException::class);
});

it('accepte un taux saisi, exprimé « 1 devise du projet = X devise d’origine »', function (): void {
    $frozen = Conversion::freeze($this->project, 'GNF', 950_000, '2026-12-10', '9 500');

    expect($frozen['amount'])->toBe(10_000)
        ->and($frozen['rate_source'])->toBe(RateSource::Saisi);

    expect(fn () => Conversion::freeze($this->project, 'GNF', 950_000, '2026-12-10', '0'))
        ->toThrow(ValidationException::class);
});

it('enregistre une dépense en GNF sur un projet en EUR, depuis le formulaire', function (): void {
    ($this->transfer)();
    actAsForCurrency($this->financier, $this->org);

    Livewire::test(CreateExpense::class)
        ->fillForm([
            'project_id' => $this->project->id,
            'budget_line_id' => $this->line->id,
            'label' => 'Location de salle',
            'original_currency' => 'GNF',
            'original_amount' => 950_000,
            'spent_on' => '2026-12-10',
            'justificatif' => [UploadedFile::fake()->createWithContent('facture.pdf', "%PDF-1.4\n%%EOF")],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $expense = $this->line->expenses()->firstOrFail();

    expect($expense->original_amount)->toBe(950_000)
        ->and($expense->original_currency)->toBe('GNF')
        ->and($expense->amount)->toBe(10_000)
        ->and($expense->rate_source)->toBe(RateSource::Transfert)
        ->and($expense->isConverted())->toBeTrue();
});

it('refuse la dépense sans taux, et la prend avec un taux saisi', function (): void {
    actAsForCurrency($this->financier, $this->org);

    $form = [
        'project_id' => $this->project->id,
        'budget_line_id' => $this->line->id,
        'label' => 'Carburant',
        'original_currency' => 'GNF',
        'original_amount' => 950_000,
        'spent_on' => '2026-12-10',
        'justificatif' => [UploadedFile::fake()->createWithContent('recu.pdf', "%PDF-1.4\n%%EOF")],
    ];

    Livewire::test(CreateExpense::class)
        ->fillForm($form)
        ->call('create')
        ->assertHasErrors(['data.manual_rate']);

    Livewire::test(CreateExpense::class)
        ->fillForm([...$form, 'manual_rate' => '9500'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect($this->line->expenses()->firstOrFail())
        ->amount->toBe(10_000)
        ->rate_source->toBe(RateSource::Saisi);
});

it('paie en devise d’origine et solde la contre-valeur sans reste d’arrondi', function (): void {
    // 1 000 000 GNF à 1 EUR = 9 500 GNF : 105,26 EUR.
    $expense = Expense::factory()->create([
        'organization_id' => $this->org->id,
        'project_id' => $this->project->id,
        'budget_line_id' => $this->line->id,
        'original_amount' => 1_000_000,
        'original_currency' => 'GNF',
        'amount' => 10_526,
        'rate' => 1 / 9500,
        'rate_source' => RateSource::Saisi,
        'spent_on' => '2026-12-10',
    ]);

    ExpenseWorkflow::recordPayment($expense, $this->financier, 333_333, now(), ExpensePaymentMethod::Virement);
    ExpenseWorkflow::recordPayment($expense->refresh(), $this->financier, 666_667, now(), ExpensePaymentMethod::Especes);
    $expense->refresh();

    expect($expense->remainingToPayOriginal())->toBe(0)
        ->and($expense->remainingToPay())->toBe(0)
        ->and($expense->paidAmount())->toBe(10_526)
        ->and((int) $expense->payments()->sum('original_amount'))->toBe(1_000_000)
        ->and($this->line->paid())->toBe(10_526)
        ->and(ExpenseWorkflow::canRecordPayment($this->financier, $expense))->toBeFalse();
});

it('garde l’avance dans sa devise, fige le taux au versement et le reprend pour les justifications', function (): void {
    ($this->transfer)();

    $advance = Advance::create([
        'organization_id' => $this->org->id,
        'project_id' => $this->project->id,
        'beneficiary_id' => $this->agent->id,
        'requested_by' => $this->agent->id,
        'purpose' => 'Mission à Kankan',
        'currency' => 'GNF',
        'amount_requested' => 950_000,
    ]);
    AdvanceWorkflow::validate($advance, $this->chef);
    AdvanceWorkflow::disburse($advance, $this->financier, 950_000, now(), ExpensePaymentMethod::Especes);
    $advance->refresh();

    expect($advance->disbursed)->toBe(950_000)
        ->and($advance->disbursed_counter)->toBe(10_000)
        ->and($advance->rate_source)->toBe(RateSource::Transfert);

    // Le taux change ensuite : les justifications gardent celui du versement.
    FundTransfer::query()->delete();

    $expense = AdvanceWorkflow::submitJustification($advance, $this->agent, [
        'budget_line_id' => $this->line->id,
        'label' => 'Hébergement',
        'amount' => 475_000,
        'spent_on' => now()->toDateString(),
    ]);

    expect($expense->original_amount)->toBe(475_000)
        ->and($expense->original_currency)->toBe('GNF')
        ->and($expense->amount)->toBe(5_000);

    AdvanceWorkflow::settle($expense->refresh(), $this->financier);
    AdvanceWorkflow::refund($advance->refresh(), $this->financier, 475_000, now());
    $advance->refresh();

    expect($advance->remainingToJustify())->toBe(0)
        ->and($advance->remainingCounter())->toBe(0)
        ->and(ProjectFinance::for($this->project->id)['avances_a_justifier'] ?? 0)->toBe(0);
});

it('compare le seuil de validation dans la devise de l’organisation', function (): void {
    $this->org->update(['settings' => ['finance' => ['validation_threshold' => 1_500_000]]]);
    ExchangeRate::create([
        'organization_id' => $this->org->id,
        'month' => now()->startOfMonth()->toDateString(),
        'base_currency' => 'EUR',
        'quote_currency' => 'GNF',
        'rate' => 10_000,
    ]);

    // 200 EUR = 2 000 000 GNF > seuil ; 100 EUR = 1 000 000 GNF < seuil.
    expect(ExpenseWorkflow::exceedsThreshold($this->org->id, 20_000, 'EUR'))->toBeTrue()
        ->and(ExpenseWorkflow::exceedsThreshold($this->org->id, 10_000, 'EUR'))->toBeFalse()
        // Sans taux connu, la direction valide.
        ->and(ExpenseWorkflow::exceedsThreshold($this->org->id, 100, 'USD'))->toBeTrue();
});
