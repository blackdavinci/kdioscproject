<?php

declare(strict_types=1);

use App\Actions\Organization\RemindExpiringDocuments;
use App\Enums\CalendarEventType;
use App\Enums\InstitutionalDocumentType;
use App\Enums\LegalStatus;
use App\Enums\PartnerType;
use App\Filament\App\Pages\Tenancy\EditOrganizationProfile;
use App\Filament\App\Resources\CalendarEvents\CalendarEventResource;
use App\Filament\App\Resources\CalendarEvents\Pages\ListCalendarEvents;
use App\Filament\App\Resources\CalendarEvents\Pages\ViewCalendarEvent;
use App\Filament\App\Resources\InstitutionalDocuments\InstitutionalDocumentResource;
use App\Filament\App\Resources\InstitutionalDocuments\Pages\CreateInstitutionalDocument;
use App\Filament\App\Resources\InstitutionalDocuments\Pages\ViewInstitutionalDocument;
use App\Filament\App\Resources\Partners\Pages\CreatePartner;
use App\Filament\App\Resources\Partners\Pages\EditPartner;
use App\Filament\App\Resources\Partners\Pages\ViewPartner;
use App\Filament\App\Resources\Partners\PartnerResource;
use App\Filament\App\Resources\Partners\RelationManagers\AgreementsRelationManager;
use App\Models\CalendarEvent;
use App\Models\InstitutionalDocument;
use App\Models\Organization;
use App\Models\Partner;
use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskMailNotice;
use App\Support\PrivateMedia;
use App\Tenancy\TenantContext;
use Database\Seeders\RolesSeeder;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;

function bootOrgUser(Organization $org, string $role): User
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
    $this->org = Organization::factory()->create(['name' => 'ABLOGUI', 'slug' => 'ablogui']);
});

it('enregistre la fiche institutionnelle complète (§6.1)', function (): void {
    bootOrgUser($this->org, 'admin');

    Livewire::test(EditOrganizationProfile::class)
        ->fillForm([
            'name' => 'ABLOGUI',
            'legal_name' => 'Association des blogueurs de Guinée',
            'legal_status' => LegalStatus::Association->value,
            'approval_number' => 'AGR-2016-042',
            'approval_date' => '2016-03-01',
            'founded_on' => '2015-11-20',
            'headquarters' => 'Kaloum, Conakry',
            'mission' => 'Promouvoir la citoyenneté numérique.',
            'vision' => 'Une Guinée où chacun participe au débat public.',
            'slug' => 'ablogui',
            'currency' => 'GNF',
            'fiscal_year_start' => 1,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $org = $this->org->fresh();

    expect($org->legal_name)->toBe('Association des blogueurs de Guinée')
        ->and($org->legal_status)->toBe(LegalStatus::Association)
        ->and($org->approval_number)->toBe('AGR-2016-042')
        ->and($org->headquarters)->toBe('Kaloum, Conakry');
});

it('laisse l’admin créer un partenaire avec ses contacts, et ses conventions (§6.1)', function (): void {
    bootOrgUser($this->org, 'admin');

    Livewire::test(CreatePartner::class)
        ->fillForm([
            'name' => 'Direction préfectorale de la santé',
            'type' => PartnerType::Administration->value,
            'email' => 'dps@example.org',
            'contacts' => [['name' => 'M. Camara', 'role' => 'Directeur', 'email' => null, 'phone' => '620000000']],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $partner = Partner::sole();
    expect($partner->type)->toBe(PartnerType::Administration)
        ->and($partner->organization_id)->toBe($this->org->id)
        ->and($partner->contacts)->toHaveCount(1);

    Livewire::test(AgreementsRelationManager::class, ['ownerRecord' => $partner, 'pageClass' => EditPartner::class])
        ->callTableAction('create', data: [
            'title' => 'Convention de collaboration 2026-2028',
            'starts_on' => '2026-01-01',
            'ends_on' => '2028-12-31',
        ])
        ->assertHasNoTableActionErrors();

    $agreement = $partner->agreements()->sole();
    expect($agreement->organization_id)->toBe($this->org->id)
        ->and($agreement->isActive(Carbon::parse('2027-06-01')))->toBeTrue()
        ->and($agreement->isActive(Carbon::parse('2029-01-01')))->toBeFalse();
});

it('ouvre la consultation à l’équipe mais réserve la gestion à l’admin, et ferme au bailleur (§6.1)', function (): void {
    bootOrgUser($this->org, 'agent_terrain');

    expect(PartnerResource::canAccess())->toBeTrue()
        ->and(PartnerResource::canCreate())->toBeFalse()
        ->and(CalendarEventResource::canCreate())->toBeFalse()
        ->and(InstitutionalDocumentResource::canCreate())->toBeFalse();

    bootOrgUser($this->org, 'bailleur');

    expect(PartnerResource::canAccess())->toBeFalse()
        ->and(InstitutionalDocumentResource::canAccess())->toBeFalse();
});

it('crée une tâche de préparation liée à l’événement, avant sa date (§6.1, RM-04)', function (): void {
    $admin = bootOrgUser($this->org, 'admin');

    $event = CalendarEvent::create([
        'title' => 'Assemblée générale 2027',
        'type' => CalendarEventType::AssembleeGenerale,
        'starts_on' => now()->addDays(30)->toDateString(),
    ]);

    Livewire::test(ListCalendarEvents::class)
        ->callTableAction('prepare', $event, data: [
            'title' => 'Préparer le rapport moral',
            'days_before' => 10,
            'assignee_user_id' => $admin->id,
        ])
        ->assertHasNoTableActionErrors();

    $task = Task::sole();
    expect($task->calendar_event_id)->toBe($event->id)
        ->and($task->project_id)->toBeNull()
        ->and($task->activity_id)->toBeNull()
        ->and($task->due_date?->toDateString())->toBe(now()->addDays(20)->toDateString())
        ->and($event->preparationTasks()->count())->toBe(1);
});

it('crée un document et calcule son état selon l’échéance (§6.1)', function (): void {
    bootOrgUser($this->org, 'admin');

    Livewire::test(CreateInstitutionalDocument::class)
        ->fillForm([
            'title' => 'Agrément du ministère',
            'type' => InstitutionalDocumentType::Agrement->value,
            'expires_on' => now()->addDays(10)->toDateString(),
            'reminder_days_before' => 30,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $doc = InstitutionalDocument::sole();
    expect($doc->state())->toBe(InstitutionalDocument::STATE_EXPIRING)
        ->and($doc->state(now()->addDays(11)))->toBe(InstitutionalDocument::STATE_EXPIRED)
        ->and($doc->state(now()->subDays(30)))->toBe(InstitutionalDocument::STATE_VALID);

    $doc->update(['expires_on' => null]);
    expect($doc->fresh()->state())->toBe(InstitutionalDocument::STATE_PERMANENT);
});

it('prévient les admins une seule fois avant l’expiration, et réarme au renouvellement (§6.1)', function (): void {
    Notification::fake();
    $admin = bootOrgUser($this->org, 'admin');
    $agent = User::factory()->create(['organization_id' => $this->org->id]);
    $agent->assignRole('agent_terrain');

    $doc = InstitutionalDocument::create([
        'title' => 'Attestation fiscale',
        'type' => InstitutionalDocumentType::AttestationFiscale,
        'expires_on' => now()->addDays(20)->toDateString(),
        'reminder_days_before' => 30,
    ]);
    InstitutionalDocument::create([
        'title' => 'Statuts',
        'type' => InstitutionalDocumentType::Statuts,
    ]);
    InstitutionalDocument::create([
        'title' => 'Attestation sociale',
        'type' => InstitutionalDocumentType::AttestationSociale,
        'expires_on' => now()->addDays(90)->toDateString(),
        'reminder_days_before' => 30,
    ]);

    app(TenantContext::class)->forget();

    expect((new RemindExpiringDocuments)->handle())->toBe(1)
        ->and((new RemindExpiringDocuments)->handle())->toBe(0);

    Notification::assertSentToTimes($admin, TaskMailNotice::class, 1);
    Notification::assertNotSentTo($agent, TaskMailNotice::class);

    // Renouvelé : nouvelle échéance → le rappel est réarmé.
    $doc->fresh()->update(['expires_on' => now()->addDays(25)->toDateString()]);
    expect($doc->fresh()->reminder_sent_at)->toBeNull()
        ->and((new RemindExpiringDocuments)->handle())->toBe(1);
});

it('isole partenaires, événements et documents par organisation (RM-01)', function (): void {
    $other = Organization::factory()->create(['name' => 'Autre OSC']);

    $mine = app(TenantContext::class)->runFor($this->org->id, fn () => [
        Partner::create(['name' => 'P1', 'type' => PartnerType::Technique]),
        CalendarEvent::create(['title' => 'AG', 'type' => CalendarEventType::AssembleeGenerale, 'starts_on' => now()->addMonth()]),
        InstitutionalDocument::create(['title' => 'Statuts', 'type' => InstitutionalDocumentType::Statuts]),
    ]);
    $theirs = app(TenantContext::class)->runFor($other->id, fn () => [
        Partner::create(['name' => 'P2', 'type' => PartnerType::Technique]),
        CalendarEvent::create(['title' => 'AG', 'type' => CalendarEventType::AssembleeGenerale, 'starts_on' => now()->addMonth()]),
        InstitutionalDocument::create(['title' => 'Statuts', 'type' => InstitutionalDocumentType::Statuts]),
    ]);

    app(TenantContext::class)->set($this->org->id);

    expect(Partner::count())->toBe(1)
        ->and(CalendarEvent::count())->toBe(1)
        ->and(InstitutionalDocument::count())->toBe(1)
        ->and(Partner::find($theirs[0]->id))->toBeNull()
        ->and(CalendarEvent::find($theirs[1]->id))->toBeNull()
        ->and(InstitutionalDocument::find($theirs[2]->id))->toBeNull()
        ->and($mine[0]->organization_id)->toBe($this->org->id);
});

it('ouvre les fiches en lecture seule, avec « Mettre à jour » réservé à l’admin', function (): void {
    bootOrgUser($this->org, 'admin');

    $partner = Partner::create(['name' => 'Direction de la santé', 'type' => PartnerType::Administration]);
    $event = CalendarEvent::create(['title' => 'Conseil', 'type' => CalendarEventType::Conseil, 'starts_on' => now()->addWeek()]);
    $doc = InstitutionalDocument::create(['title' => 'Agrément', 'type' => InstitutionalDocumentType::Agrement]);

    Livewire::test(ViewPartner::class, ['record' => $partner->getRouteKey()])
        ->assertSee('Direction de la santé')
        ->assertDontSeeHtml('wire:model="data.name"')
        ->assertActionVisible('edit');
    Livewire::test(ViewCalendarEvent::class, ['record' => $event->getRouteKey()])->assertSee('Conseil');
    Livewire::test(ViewInstitutionalDocument::class, ['record' => $doc->getRouteKey()])->assertSee('Sans échéance');

    Livewire::test(EditPartner::class, ['record' => $partner->getRouteKey()])
        ->fillForm(['name' => 'Direction préfectorale de la santé'])
        ->call('save')
        ->assertRedirect(PartnerResource::getUrl('view', ['record' => $partner]));

    bootOrgUser($this->org, 'chef_projet');

    Livewire::test(ViewPartner::class, ['record' => $partner->getRouteKey()])
        ->assertActionHidden('edit');
});

it('range les documents institutionnels hors du dossier public et ne les ouvre que par lien signé', function (): void {
    bootOrgUser($this->org, 'admin');

    // Dépôt par le vrai formulaire, comme le ferait l'utilisateur.
    Livewire::test(CreateInstitutionalDocument::class)
        ->fillForm([
            'title' => 'Statuts',
            'type' => InstitutionalDocumentType::Statuts->value,
            'fichier' => UploadedFile::fake()->createWithContent('statuts.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF"),
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $doc = InstitutionalDocument::sole();
    $media = $doc->getFirstMedia('fichier');
    expect($media)->not->toBeNull();

    expect($media->disk)->toBe(PrivateMedia::DISK)
        ->and(Storage::disk('public')->exists($media->getPathRelativeToRoot()))->toBeFalse()
        ->and(Storage::disk(PrivateMedia::DISK)->exists($media->getPathRelativeToRoot()))->toBeTrue();

    $signed = (string) PrivateMedia::url($media);
    $path = parse_url($signed, PHP_URL_PATH);

    $this->get($signed)->assertSuccessful();
    $this->get($path)->assertForbidden();

    $this->travel(31)->minutes();
    $this->get($signed)->assertForbidden();

    $media->delete();
});
