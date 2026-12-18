<?php

declare(strict_types=1);

use App\Enums\DonorType;
use App\Filament\Admin\Resources\Billing\Plans\PlanResource;
use App\Filament\Admin\Resources\Donors\DonorResource;
use App\Filament\Admin\Resources\GeoUnits\GeoUnitResource;
use App\Filament\Admin\Resources\Organizations\OrganizationResource;
use App\Filament\Admin\Resources\Organizations\Pages\ViewOrganization;
use App\Filament\Admin\Resources\Sectors\SectorResource;
use App\Models\Billing\Plan;
use App\Models\Donor;
use App\Models\GeoUnit;
use App\Models\Organization;
use App\Models\PlatformUser;
use App\Models\Sector;
use Database\Seeders\BillingSeeder;
use Database\Seeders\NationalReferentialsSeeder;
use Filament\Facades\Filament;
use Livewire\Livewire;

/*
|--------------------------------------------------------------------------
| Smoke test du panel super-admin : chaque page se charge sans erreur (200).
|--------------------------------------------------------------------------
*/

beforeEach(function (): void {
    config(['kdiosc.enforce_admin_two_factor' => false]);

    $this->seed(NationalReferentialsSeeder::class);
    $this->seed(BillingSeeder::class);

    $this->super = PlatformUser::factory()->create();

    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

$pages = [
    '', 'organizations', 'organizations/create',
    'geo-units', 'geo-referential',
    'sectors', 'donors',
    'billing/plans', 'billing/subscriptions', 'billing/invoices', 'billing-settings-page',
    'health-check-results', 'backups',
];

it('charge la page admin sans erreur', function (string $path): void {
    $url = '/admin'.($path === '' ? '' : '/'.$path);

    $this->actingAs($this->super, 'platform')->get($url)->assertSuccessful();
})->with($pages);

it('ouvre la fiche en lecture seule avec le bouton « Mettre à jour »', function (string $resource, Closure $makeRecord): void {
    $record = $makeRecord();

    $this->actingAs($this->super, 'platform')
        ->get($resource::getUrl('view', ['record' => $record], panel: 'admin'))
        ->assertSuccessful()
        ->assertSee($record->getAttribute('name'))
        ->assertSee('Mettre à jour')
        ->assertDontSee('wire:model="data.', false);
})->with([
    'organisation' => [OrganizationResource::class, fn () => Organization::factory()->create(['name' => 'ONG Fiche Test'])],
    'secteur' => [SectorResource::class, fn () => Sector::query()->create(['name' => 'Secteur Fiche Test', 'organization_id' => null])],
    'bailleur' => [DonorResource::class, fn () => Donor::query()->create(['name' => 'Bailleur Fiche Test', 'sigle' => 'BFT', 'type' => DonorType::Bilateral, 'organization_id' => null])],
    'unité administrative' => [GeoUnitResource::class, fn () => GeoUnit::factory()->region()->create(['name' => 'Région Fiche Test'])],
    'plan' => [PlanResource::class, fn () => Plan::factory()->create(['name' => 'Plan Fiche Test'])],
]);

it('suspend une organisation depuis sa fiche', function (): void {
    $org = Organization::factory()->create();

    $this->actingAs($this->super, 'platform');

    Livewire::test(ViewOrganization::class, ['record' => $org->getKey()])
        ->callAction('suspend', data: ['reason' => 'Contrôle'])
        ->assertHasNoActionErrors();

    expect($org->fresh()->isActive())->toBeFalse();
});
