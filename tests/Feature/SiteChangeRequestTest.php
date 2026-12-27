<?php

declare(strict_types=1);

namespace Modules\Roosko\Tests\Feature;

use Filament\Facades\Filament;
use Filament\Notifications\DatabaseNotification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Modules\Roosko\Actions\ApproveSiteChangeRequestAction;
use Modules\Roosko\Actions\CancelSiteChangeRequestAction;
use Modules\Roosko\Actions\GetPlantTodoCountsAction;
use Modules\Roosko\Actions\NormalizeRentriSiteNumberAction;
use Modules\Roosko\Actions\RejectSiteChangeRequestAction;
use Modules\Roosko\Actions\RequestSiteChangeAction;
use Modules\Roosko\Database\Seeders\CustomerRoleSeeder;
use Modules\Roosko\Database\Seeders\RooskoPermissionSeeder;
use Modules\Roosko\Enums\SiteChangeRequestStatusEnum;
use Modules\Roosko\Exceptions\SiteChangeException;
use Modules\Roosko\Filament\Customer\Resources\CustomerSiteChangeRequestResource;
use Modules\Roosko\Filament\Customer\Resources\CustomerSiteChangeRequestResource\Pages\ListCustomerSiteChangeRequests;
use Modules\Roosko\Filament\Customer\Resources\CustomerSiteResource\Pages\EditCustomerSite;
use Modules\Roosko\Filament\Customer\Resources\CustomerSiteResource\Pages\ViewCustomerSite;
use Modules\Roosko\Filament\Resources\SiteChangeRequestResource\Pages\ListSiteChangeRequests;
use Modules\Roosko\Filament\Resources\SiteChangeRequestResource\Pages\ViewSiteChangeRequest;
use Modules\Roosko\Models\Profile;
use Modules\Roosko\Models\SiteChangeRequest;
use Modules\Roosko\Tests\TestCase;
use Modules\User\Models\Role;
use Modules\User\Models\Tenant;
use Modules\User\Models\User;
use Modules\Waste\Models\Operator;
use Modules\Waste\Models\OperatorSite;
use Modules\Xot\Actions\Cast\SafeIntCastAction;
use PHPUnit\Framework\Assert;

use function Pest\Laravel\actingAs;
use function Safe\json_encode;

/*
 * Story 08 (base#16): il cliente propone numero RENTRI e stato dei propri cantieri, l'impianto approva
 * o respinge, tutto resta tracciato.
 */

uses(TestCase::class);

function siteChangeUser(string ...$roles): User
{
    // profiles.id e' autoincrement solo dopo una migrazione MySQL: id assegnato qui (come AuthorizationTest).
    $user = User::withoutEvents(static fn (): User => User::factory()->create());
    (new Profile)->forceFill(['id' => random_int(100000, 999999999), 'user_id' => $user->id])->saveQuietly();
    foreach ($roles as $role) {
        $user->assignRole(Role::findOrCreate($role));
    }

    return $user->refresh();
}

/**
 * Cliente con un soggetto, un cantiere (numero OP1, attivo) e un utente cliente membro.
 *
 * @return array{tenant: Tenant, operator: Operator, site: OperatorSite, user: User}
 */
function siteChangeCustomer(string $name): array
{
    $tenant = Tenant::factory()->create(['name' => $name.' '.Str::random(6)]);
    $operator = Operator::factory()->create([
        'business_name' => 'Impresa '.$name.' '.Str::random(4),
        'fiscal_code' => (string) random_int(10000000000, 99999999999),
        'roles' => ['producer'],
        'is_active' => true,
        'tenant_id' => $tenant->getKey(),
    ]);
    $site = OperatorSite::factory()->create([
        'operator_id' => $operator->id,
        'name' => 'Cantiere '.$name,
        'is_plant' => false,
        'is_active' => true,
        'rentri_site_number' => 'OP1',
    ]);
    $user = siteChangeUser(CustomerRoleSeeder::ROLE);
    $user->tenants()->attach($tenant->getKey());

    return ['tenant' => $tenant, 'operator' => $operator, 'site' => $site, 'user' => $user->refresh()];
}

beforeEach(function (): void {
    Queue::fake();
    Notification::fake();
    (new RooskoPermissionSeeder)->run();
    (new CustomerRoleSeeder)->run();
    $this->a = siteChangeCustomer('A');
    $this->b = siteChangeCustomer('B');
    $this->acceptance = siteChangeUser(RooskoPermissionSeeder::ACCEPTANCE);
    $this->operator = siteChangeUser(RooskoPermissionSeeder::OPERATOR);
});

afterEach(function (): void {
    Filament::setTenant(null, isQuiet: true);
});

describe('stati della proposta', function (): void {
    test(':dataset', function (SiteChangeRequestStatusEnum $from, SiteChangeRequestStatusEnum $to, bool $allowed): void {
        Assert::assertSame($allowed, $from->canTransitionTo($to));
    })->with([
        'in attesa → approvata' => [SiteChangeRequestStatusEnum::PENDING, SiteChangeRequestStatusEnum::APPROVED, true],
        'in attesa → respinta' => [SiteChangeRequestStatusEnum::PENDING, SiteChangeRequestStatusEnum::REJECTED, true],
        'in attesa → ritirata' => [SiteChangeRequestStatusEnum::PENDING, SiteChangeRequestStatusEnum::CANCELLED, true],
        'approvata → respinta' => [SiteChangeRequestStatusEnum::APPROVED, SiteChangeRequestStatusEnum::REJECTED, false],
        'respinta → approvata' => [SiteChangeRequestStatusEnum::REJECTED, SiteChangeRequestStatusEnum::APPROVED, false],
        'ritirata → in attesa' => [SiteChangeRequestStatusEnum::CANCELLED, SiteChangeRequestStatusEnum::PENDING, false],
        'approvata → ritirata' => [SiteChangeRequestStatusEnum::APPROVED, SiteChangeRequestStatusEnum::CANCELLED, false],
    ]);

    test('valori salvati degli stati', function (SiteChangeRequestStatusEnum $status, string $value): void {
        Assert::assertSame($value, $status->value);
    })->with([
        [SiteChangeRequestStatusEnum::PENDING, 'pending'],
        [SiteChangeRequestStatusEnum::APPROVED, 'approved'],
        [SiteChangeRequestStatusEnum::REJECTED, 'rejected'],
        [SiteChangeRequestStatusEnum::CANCELLED, 'cancelled'],
    ]);
});

describe('proposta del cliente', function (): void {
    test('registra valori proposti e fotografia, non tocca il cantiere, avvisa chi decide', function (): void {
        $request = app(RequestSiteChangeAction::class)->execute(
            $this->a['site'],
            $this->a['user'],
            ['rentri_site_number' => ' op2-ab ', 'is_active' => false],
            'Nuova iscrizione',
        );

        Assert::assertSame(SiteChangeRequestStatusEnum::PENDING, $request->status);
        Assert::assertSame(['rentri_site_number' => 'OP2-AB', 'is_active' => false], $request->requested_values);
        Assert::assertSame(['rentri_site_number' => 'OP1', 'is_active' => true], $request->previous_values);
        Assert::assertSame($this->a['user']->id, $request->requested_by);
        Assert::assertSame('Nuova iscrizione', $request->request_note);
        Assert::assertSame('OP1', $this->a['site']->refresh()->rentri_site_number);
        Assert::assertTrue($this->a['site']->is_active);

        Notification::assertSentTo($this->acceptance, DatabaseNotification::class);
        Notification::assertNotSentTo($this->operator, DatabaseNotification::class);
        Notification::assertNotSentTo($this->a['user'], DatabaseNotification::class);
    });

    test('solo i campi che cambiano entrano nella proposta', function (): void {
        $request = app(RequestSiteChangeAction::class)->execute($this->a['site'], $this->a['user'], ['rentri_site_number' => 'OP1', 'is_active' => false]);

        Assert::assertSame(['is_active' => false], $request->requested_values);
        Assert::assertSame(['is_active' => true], $request->previous_values);
    });

    test('rifiutata se non cambia nulla, se il numero non e\' valido, se c\'e\' gia\' una proposta in attesa', function (): void {
        $request = app(RequestSiteChangeAction::class);

        Assert::assertSame(0, SiteChangeRequest::query()->count());
        expect(fn () => $request->execute($this->a['site'], $this->a['user'], ['rentri_site_number' => 'op1', 'is_active' => true]))->toThrow(SiteChangeException::class)
            ->and(fn () => $request->execute($this->a['site'], $this->a['user'], ['rentri_site_number' => 'UL-1']))->toThrow(SiteChangeException::class)
            ->and(fn () => $request->execute($this->a['site'], $this->a['user'], ['rentri_site_number' => 'OP 12']))->toThrow(SiteChangeException::class);

        $request->execute($this->a['site'], $this->a['user'], ['is_active' => false]);
        expect(fn () => $request->execute($this->a['site'], $this->a['user'], ['rentri_site_number' => 'OP3']))->toThrow(SiteChangeException::class);
        Assert::assertSame(1, SiteChangeRequest::query()->count());
    });

    test('il numero si puo\' anche togliere', function (): void {
        $request = app(RequestSiteChangeAction::class)->execute($this->a['site'], $this->a['user'], ['rentri_site_number' => '  ']);

        Assert::assertSame(['rentri_site_number' => null], $request->requested_values);
    });

    test('mai sui cantieri di un altro cliente, sul sito dell\'impianto o senza ruolo cliente', function (): void {
        $plantSite = OperatorSite::factory()->create(['operator_id' => $this->a['operator']->id, 'is_plant' => true]);
        $request = app(RequestSiteChangeAction::class);

        expect(fn () => $request->execute($this->b['site'], $this->a['user'], ['is_active' => false]))->toThrow(SiteChangeException::class)
            ->and(fn () => $request->execute($plantSite, $this->a['user'], ['is_active' => false]))->toThrow(SiteChangeException::class)
            ->and(fn () => $request->execute($this->a['site'], $this->acceptance, ['is_active' => false]))->toThrow(AuthorizationException::class);
        Assert::assertSame(0, SiteChangeRequest::query()->count());
    });

    test('forma del numero RENTRI', function (string $value, bool $valid): void {
        Assert::assertSame($valid, app(NormalizeRentriSiteNumberAction::class)->isValid($value));
    })->with([
        ['OP108UU00000018', true],
        ['OP1-RM0001', true],
        ['OP', false],
        ['UL-1', false],
        ['OP-1', false],
        ['OP1--2', false],
        ['OP 1', false],
        ['OP'.str_repeat('1', 63), false],
    ]);
});

describe('decisione dell\'impianto', function (): void {
    beforeEach(function (): void {
        $this->request = app(RequestSiteChangeAction::class)->execute($this->a['site'], $this->a['user'], ['rentri_site_number' => 'OP2', 'is_active' => false]);
    });

    test('approvazione: il cantiere prende i valori proposti, decisione registrata, cliente avvisato', function (): void {
        app(ApproveSiteChangeRequestAction::class)->execute($this->request, $this->acceptance);

        $site = $this->a['site']->refresh();
        $request = $this->request->refresh();
        Assert::assertSame('OP2', $site->rentri_site_number);
        Assert::assertFalse($site->is_active);
        Assert::assertSame(SiteChangeRequestStatusEnum::APPROVED, $request->status);
        Assert::assertSame($this->acceptance->id, $request->decided_by);
        Assert::assertNotNull($request->decided_at);
        Notification::assertSentTo($this->a['user'], DatabaseNotification::class);
    });

    test('concorrenza: se il valore attuale non e\' piu\' quello fotografato non si applica nulla', function (): void {
        // Dopo la proposta l'accettazione corregge il numero dal pannello Waste.
        $this->a['site']->forceFill(['rentri_site_number' => 'OP9'])->save();

        expect(fn () => app(ApproveSiteChangeRequestAction::class)->execute($this->request, $this->acceptance))->toThrow(SiteChangeException::class);

        $site = $this->a['site']->refresh();
        Assert::assertSame('OP9', $site->rentri_site_number);
        Assert::assertTrue($site->is_active, 'neanche lo stato, proposto insieme, deve cambiare');
        Assert::assertSame(SiteChangeRequestStatusEnum::PENDING, $this->request->refresh()->status);
    });

    test('il numero proposto si ricontrolla all\'approvazione', function (): void {
        SiteChangeRequest::query()->whereKey($this->request->id)->update(['requested_values' => json_encode(['rentri_site_number' => 'FALSO', 'is_active' => false])]);

        expect(fn () => app(ApproveSiteChangeRequestAction::class)->execute($this->request->refresh(), $this->acceptance))->toThrow(SiteChangeException::class);
        Assert::assertSame('OP1', $this->a['site']->refresh()->rentri_site_number);
        Assert::assertTrue($this->a['site']->is_active);
    });

    test('una proposta si decide una volta sola', function (): void {
        $stale = SiteChangeRequest::query()->findOrFail($this->request->id);
        app(RejectSiteChangeRequestAction::class)->execute($this->request, $this->acceptance, 'Numero non corrispondente');

        // Istanza letta prima del respingimento: la policy la vede in attesa, la transazione no.
        expect(fn () => app(ApproveSiteChangeRequestAction::class)->execute($stale, $this->acceptance))->toThrow(\InvalidArgumentException::class);
        Assert::assertSame('OP1', $this->a['site']->refresh()->rentri_site_number);
    });

    test('respingimento: motivo obbligatorio, cantiere invariato, cliente avvisato', function (): void {
        expect(fn () => app(RejectSiteChangeRequestAction::class)->execute($this->request, $this->acceptance, '   '))->toThrow(SiteChangeException::class);

        app(RejectSiteChangeRequestAction::class)->execute($this->request, $this->acceptance, 'Numero non corrispondente');

        $request = $this->request->refresh();
        Assert::assertSame(SiteChangeRequestStatusEnum::REJECTED, $request->status);
        Assert::assertSame('Numero non corrispondente', $request->decision_reason);
        Assert::assertSame($this->acceptance->id, $request->decided_by);
        Assert::assertSame('OP1', $this->a['site']->refresh()->rentri_site_number);
        Notification::assertSentTo($this->a['user'], DatabaseNotification::class);
    });

    test('senza il permesso di decidere non si approva ne\' si respinge', function (): void {
        expect(fn () => app(ApproveSiteChangeRequestAction::class)->execute($this->request, $this->operator))->toThrow(AuthorizationException::class)
            ->and(fn () => app(RejectSiteChangeRequestAction::class)->execute($this->request, $this->a['user'], 'no'))->toThrow(AuthorizationException::class);
        Assert::assertSame(SiteChangeRequestStatusEnum::PENDING, $this->request->refresh()->status);
    });

    test('ritiro: solo chi ha proposto, solo finche\' e\' in attesa', function (): void {
        $colleague = siteChangeUser(CustomerRoleSeeder::ROLE);
        $colleague->tenants()->attach($this->a['tenant']->getKey());

        expect(fn () => app(CancelSiteChangeRequestAction::class)->execute($this->request, $colleague))->toThrow(AuthorizationException::class);

        app(CancelSiteChangeRequestAction::class)->execute($this->request, $this->a['user']);
        Assert::assertSame(SiteChangeRequestStatusEnum::CANCELLED, $this->request->refresh()->status);
        Assert::assertSame('OP1', $this->a['site']->refresh()->rentri_site_number);

        expect(fn () => app(CancelSiteChangeRequestAction::class)->execute($this->request, $this->a['user']))->toThrow(AuthorizationException::class)
            ->and(fn () => app(ApproveSiteChangeRequestAction::class)->execute($this->request, $this->acceptance))->toThrow(AuthorizationException::class);

        // Ritirata, il cliente puo' fare una nuova proposta sullo stesso cantiere.
        $again = app(RequestSiteChangeAction::class)->execute($this->a['site'], $this->a['user'], ['is_active' => false]);
        Assert::assertSame(SiteChangeRequestStatusEnum::PENDING, $again->status);
    });

    test('policy: chi vede e chi decide', function (): void {
        Assert::assertTrue(Gate::forUser($this->acceptance)->allows('viewAny', SiteChangeRequest::class));
        Assert::assertTrue(Gate::forUser($this->acceptance)->allows('approve', $this->request));
        Assert::assertFalse(Gate::forUser($this->acceptance)->allows('cancel', $this->request));
        Assert::assertFalse(Gate::forUser($this->operator)->allows('viewAny', SiteChangeRequest::class));
        Assert::assertFalse(Gate::forUser($this->operator)->allows('approve', $this->request));
        Assert::assertTrue(Gate::forUser($this->a['user'])->allows('view', $this->request));
        Assert::assertTrue(Gate::forUser($this->a['user'])->allows('cancel', $this->request));
        Assert::assertFalse(Gate::forUser($this->a['user'])->allows('approve', $this->request));
        Assert::assertFalse(Gate::forUser($this->a['user'])->allows('viewAny', SiteChangeRequest::class));
        Assert::assertFalse(Gate::forUser($this->b['user'])->allows('view', $this->request));
        Assert::assertFalse(Gate::forUser($this->b['user'])->allows('cancel', $this->request));
        foreach (['update', 'delete'] as $ability) {
            Assert::assertFalse(Gate::forUser($this->acceptance)->allows($ability, $this->request), $ability);
        }
    });

    test('dashboard: le proposte in attesa sono una voce di «Da fare», con lo stesso filtro della lista', function (): void {
        app(RequestSiteChangeAction::class)->execute($this->b['site'], $this->b['user'], ['is_active' => false]);
        Assert::assertSame(2, app(GetPlantTodoCountsAction::class)->execute()->pendingSiteChangeRequests);

        app(RejectSiteChangeRequestAction::class)->execute($this->request, $this->acceptance, 'no');
        Assert::assertSame(1, app(GetPlantTodoCountsAction::class)->execute()->pendingSiteChangeRequests);
        Assert::assertSame(['status' => ['values' => ['pending']]], GetPlantTodoCountsAction::listFilters()['pending_site_change_requests']);
    });
});

test('permessi: decide l\'accettazione (e il responsabile tecnico), non l\'operatore di piazzale', function (): void {
    $matrix = RooskoPermissionSeeder::matrix();

    Assert::assertContains('site_change_request.decide', $matrix[RooskoPermissionSeeder::ACCEPTANCE]);
    Assert::assertContains('site_change_request.decide', $matrix[RooskoPermissionSeeder::TECHNICAL_MANAGER]);
    Assert::assertNotContains('site_change_request.decide', $matrix[RooskoPermissionSeeder::OPERATOR]);
    Assert::assertNotContains('site_change_request.viewAny', $matrix[RooskoPermissionSeeder::OPERATOR]);
});

describe('pannello dell\'impianto', function (): void {
    beforeEach(function (): void {
        Filament::setCurrentPanel(Filament::getPanel('roosko::admin'));
        $this->request = app(RequestSiteChangeAction::class)->execute($this->a['site'], $this->a['user'], ['rentri_site_number' => 'OP2']);
        actingAs($this->acceptance);
    });

    test('elenco e pagina della proposta si aprono; Approva applica la modifica', function (): void {
        Livewire::test(ListSiteChangeRequests::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$this->request]);

        Livewire::test(ViewSiteChangeRequest::class, ['record' => $this->request->getRouteKey()])
            ->assertOk()
            ->assertSee('OP2')
            ->assertActionVisible('approve')
            ->assertActionVisible('reject')
            ->callAction('approve')
            ->assertHasNoActionErrors();

        Assert::assertSame('OP2', $this->a['site']->refresh()->rentri_site_number);
        Assert::assertSame(SiteChangeRequestStatusEnum::APPROVED, $this->request->refresh()->status);
    });

    test('Respingi chiede il motivo', function (): void {
        Livewire::test(ViewSiteChangeRequest::class, ['record' => $this->request->getRouteKey()])
            ->callAction('reject', ['reason' => ''])
            ->assertHasActionErrors(['reason' => 'required']);
        Assert::assertSame(SiteChangeRequestStatusEnum::PENDING, $this->request->refresh()->status);

        Livewire::test(ViewSiteChangeRequest::class, ['record' => $this->request->getRouteKey()])
            ->callAction('reject', ['reason' => 'Numero non corrispondente'])
            ->assertHasNoActionErrors();

        Assert::assertSame(SiteChangeRequestStatusEnum::REJECTED, $this->request->refresh()->status);
    });

    test('senza permesso di decidere i bottoni non ci sono', function (): void {
        $viewer = siteChangeUser();
        $viewer->givePermissionTo(['site_change_request.viewAny', 'site_change_request.view']);
        actingAs($viewer);

        Livewire::test(ViewSiteChangeRequest::class, ['record' => $this->request->getRouteKey()])
            ->assertOk()
            ->assertActionHidden('approve')
            ->assertActionHidden('reject');
    });
});

describe('area clienti', function (): void {
    beforeEach(function (): void {
        Filament::setCurrentPanel(Filament::getPanel('roosko::customer'));
        Filament::setTenant($this->a['tenant'], isQuiet: true);
        actingAs($this->a['user']);
    });

    test('dal cantiere «Proponi modifica» crea la proposta e il cantiere non cambia', function (): void {
        Livewire::test(ViewCustomerSite::class, ['record' => $this->a['site']->getRouteKey()])
            ->assertOk()
            ->assertActionVisible('propose_change')
            ->assertActionEnabled('propose_change')
            ->callAction('propose_change', ['rentri_site_number' => 'non valido', 'is_active' => true])
            ->assertHasActionErrors(['rentri_site_number']);
        Assert::assertSame(0, SiteChangeRequest::query()->count());

        Livewire::test(ViewCustomerSite::class, ['record' => $this->a['site']->getRouteKey()])
            ->callAction('propose_change', ['rentri_site_number' => 'op5', 'is_active' => true, 'request_note' => 'Nuova iscrizione'])
            ->assertHasNoActionErrors();

        $request = SiteChangeRequest::query()->where('operator_site_id', $this->a['site']->id)->sole();
        Assert::assertSame(['rentri_site_number' => 'OP5'], $request->requested_values);
        Assert::assertSame('OP1', $this->a['site']->refresh()->rentri_site_number);

        Livewire::test(ViewCustomerSite::class, ['record' => $this->a['site']->getRouteKey()])
            ->assertSee('OP5')
            ->assertActionDisabled('propose_change');
    });

    test('la modifica del cantiere non salva numero RENTRI e stato', function (): void {
        $page = new EditCustomerSite;
        $page->record = $this->a['site'];
        $data = (new \ReflectionMethod($page, 'mutateFormDataBeforeSave'))->invoke($page, ['name' => 'Nuovo nome', 'rentri_site_number' => 'OP7', 'is_active' => false]);

        Assert::assertSame(['name' => 'Nuovo nome'], $data);
    });

    test('elenco delle proprie proposte con ritiro; quelle di un altro cliente non si vedono', function (): void {
        $mine = app(RequestSiteChangeAction::class)->execute($this->a['site'], $this->a['user'], ['is_active' => false]);
        $other = app(RequestSiteChangeAction::class)->execute($this->b['site'], $this->b['user'], ['is_active' => false]);

        $visible = array_map(SafeIntCastAction::cast(...), CustomerSiteChangeRequestResource::getEloquentQuery()->pluck('id')->all());
        Assert::assertSame([$mine->id], $visible);
        Assert::assertNull(CustomerSiteChangeRequestResource::resolveRecordRouteBinding($other->id));

        Livewire::test(ListCustomerSiteChangeRequests::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$mine])
            ->assertCanNotSeeTableRecords([$other])
            ->callTableAction('cancel', $mine)
            ->assertHasNoTableActionErrors();

        Assert::assertSame(SiteChangeRequestStatusEnum::CANCELLED, $mine->refresh()->status);
    });
});
