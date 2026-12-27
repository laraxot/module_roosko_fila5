<?php

declare(strict_types=1);

namespace Modules\Roosko\Tests\Feature;

use Filament\Facades\Filament;
use Filament\GlobalSearch\GlobalSearchResult;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Modules\Roosko\Actions\CreateShipmentAction;
use Modules\Roosko\Actions\ReceiveDeliveryAction;
use Modules\Roosko\Database\Seeders\RooskoPermissionSeeder;
use Modules\Roosko\Enums\DeliveryStatusEnum;
use Modules\Roosko\Enums\LotClassificationEnum;
use Modules\Roosko\Enums\ShipmentDocumentEnum;
use Modules\Roosko\Models\Profile;
use Modules\Roosko\Tests\Support\PlantFixture;
use Modules\Roosko\Tests\TestCase;
use Modules\User\Models\Role;
use Modules\User\Models\Tenant;
use Modules\User\Models\User;
use Modules\Waste\Enums\WasteOperationEnum;
use Modules\Xot\Filament\GlobalSearch\PanelsGlobalSearchProvider;
use PHPUnit\Framework\Assert;

use function Pest\Laravel\actingAs;

/*
 * Ricerca globale dei pannelli di dominio (mod+k): conferimenti, lotti e uscite per codice, e da qui anche le risorse
 * degli altri pannelli di dominio che l'utente può aprire (PanelsGlobalSearchProvider di Xot, acceso da
 * `xra.filament.global_search_panels`). Vedi Modules/Xot/docs/wiki/filament-panel-features.md.
 */

uses(TestCase::class);

const ROOSKO_SEARCH_PANELS = ['roosko::admin', 'waste::admin', 'warehouse::admin', 'labeling::admin', 'processing::admin', 'weighing::admin', 'rentri::admin'];

beforeEach(function (): void {
    Queue::fake();
    app()->setLocale('it');
    config(['xra.filament.global_search_panels' => ROOSKO_SEARCH_PANELS]);
    (new RooskoPermissionSeeder)->run();
    $this->plant = PlantFixture::build();
    $this->tenant = Tenant::factory()->create(['name' => 'Impianto '.Str::random(6)]);
});

afterEach(function (): void {
    Filament::setTenant(null, isQuiet: true);
});

/**
 * Utente con un ruolo operativo e i ruoli dei pannelli che quel ruolo usa (RooskoPermissionSeeder::PANEL_ROLES),
 * nel pannello Roosko.
 */
function actingAsPlantRole(string $role, Tenant $tenant): User
{
    // profiles.id e' autoincrement solo dopo una migrazione MySQL: id assegnato qui.
    $user = User::withoutEvents(static fn (): User => User::factory()->create());
    (new Profile)->forceFill(['id' => random_int(100000, 999999999), 'user_id' => $user->id])->saveQuietly();
    $user->assignRole($role);
    foreach (RooskoPermissionSeeder::PANEL_ROLES[$role] as $panelRole) {
        $user->assignRole(Role::findOrCreate($panelRole));
    }
    $user->tenants()->attach($tenant->getKey());
    actingAs($user->refresh());
    Filament::setCurrentPanel(Filament::getPanel('roosko::admin'));
    Filament::setTenant($tenant, isQuiet: true);

    return $user;
}

/**
 * @return array<string, list<GlobalSearchResult>> categoria => risultati
 */
function globalSearch(string $search): array
{
    $categories = [];
    foreach (app(PanelsGlobalSearchProvider::class)->getResults($search)->getCategories() as $category => $items) {
        Assert::assertIsIterable($items);
        $categories[(string) $category] = [];
        foreach ($items as $item) {
            Assert::assertInstanceOf(GlobalSearchResult::class, $item);
            $categories[(string) $category][] = $item;
        }
    }

    return $categories;
}

test('un conferimento si trova per codice, con FIR, produttore e stato', function (): void {
    /** @var PlantFixture $plant */
    $plant = $this->plant;
    $delivery = app(ReceiveDeliveryAction::class)->execute($plant->fir($plant->plastics), $plant->plant, $plant->warehouse);
    actingAsPlantRole(RooskoPermissionSeeder::ACCEPTANCE, $this->tenant);

    $results = globalSearch($delivery->code)['Conferimenti'] ?? [];

    Assert::assertCount(1, $results);
    Assert::assertSame($delivery->code, $results[0]->title);
    Assert::assertStringContainsString('/roosko/admin/deliveries/'.$delivery->id, $results[0]->url);
    Assert::assertSame([
        'FIR' => $delivery->fir->number,
        'Produttore' => $plant->producer->business_name,
        'Stato' => DeliveryStatusEnum::ARRIVED->getLabel(),
    ], $results[0]->details);
});

test('i lotti si trovano per codice del conferimento e si chiamano con il codice della loro unità', function (): void {
    /** @var PlantFixture $plant */
    $plant = $this->plant;
    $accepted = $plant->receiveAndAccept($plant->plastics, [400.0, 600.0]);
    actingAsPlantRole(RooskoPermissionSeeder::ACCEPTANCE, $this->tenant);

    $results = globalSearch($accepted['delivery']->code)['Lotti'] ?? [];

    Assert::assertCount(count($accepted['units']), $results);
    foreach ($accepted['units'] as $i => $unit) {
        Assert::assertSame($unit->code, $results[$i]->title);
    }
    Assert::assertSame([
        'Codice EER' => $plant->plastics->display_code,
        'Conferimento' => $accepted['delivery']->code,
        'Classificazione' => LotClassificationEnum::WASTE->getLabel(),
    ], $results[0]->details);
});

test('un\'uscita si trova per codice e per numero del documento', function (): void {
    /** @var PlantFixture $plant */
    $plant = $this->plant;
    $documentNumber = 'DDT-'.Str::upper(Str::random(6));
    $shipment = app(CreateShipmentAction::class)->execute($plant->warehouse, $plant->recipient, ShipmentDocumentEnum::FIR, WasteOperationEnum::R13, documentNumber: $documentNumber);
    actingAsPlantRole(RooskoPermissionSeeder::ACCEPTANCE, $this->tenant);

    foreach ([$shipment->code, $documentNumber] as $term) {
        $results = globalSearch($term)['Uscite'] ?? [];

        Assert::assertCount(1, $results, $term);
        Assert::assertSame($shipment->code, $results[0]->title);
        Assert::assertSame($plant->recipient->business_name, $results[0]->details['Destinatario'] ?? null);
        Assert::assertSame($documentNumber, $results[0]->details['Documento'] ?? null);
    }
});

test('dal pannello Roosko si trovano i formulari del pannello Rifiuti, con il link a quel pannello', function (): void {
    /** @var PlantFixture $plant */
    $plant = $this->plant;
    $fir = $plant->fir($plant->plastics);
    actingAsPlantRole(RooskoPermissionSeeder::ACCEPTANCE, $this->tenant);

    $categories = globalSearch((string) $fir->number);
    $firs = collect($categories)->first(static fn (array $items, string $category): bool => str_starts_with($category, 'Formulari'));

    Assert::assertIsArray($firs, 'categorie: '.implode(', ', array_keys($categories)));
    Assert::assertCount(1, $firs);
    Assert::assertSame($fir->number, $firs[0]->title);
    Assert::assertStringContainsString('/waste/admin/firs/'.$fir->id, $firs[0]->url);
    // Il pannello corrente resta quello da cui si cerca.
    Assert::assertSame('roosko::admin', Filament::getCurrentPanel()?->getId());
});

test('i pannelli che l\'utente non può aprire restano fuori dalla ricerca', function (): void {
    /** @var PlantFixture $plant */
    $plant = $this->plant;
    $fir = $plant->fir($plant->plastics);
    // L'operatore di piazzale ha solo il pannello Roosko (PANEL_ROLES).
    actingAsPlantRole(RooskoPermissionSeeder::OPERATOR, $this->tenant);

    Assert::assertSame([], globalSearch((string) $fir->number));
});

test('senza la lista dei pannelli la ricerca resta nel pannello aperto', function (): void {
    config(['xra.filament.global_search_panels' => []]);
    /** @var PlantFixture $plant */
    $plant = $this->plant;
    $fir = $plant->fir($plant->plastics);
    actingAsPlantRole(RooskoPermissionSeeder::ACCEPTANCE, $this->tenant);

    Assert::assertSame([], globalSearch((string) $fir->number));
});

test('le query della ricerca non crescono con i risultati', function (): void {
    /** @var PlantFixture $plant */
    $plant = $this->plant;
    $receive = static fn () => app(ReceiveDeliveryAction::class)->execute($plant->fir($plant->plastics), $plant->plant, $plant->warehouse);
    $receive();
    actingAsPlantRole(RooskoPermissionSeeder::ACCEPTANCE, $this->tenant);

    $count = static function (): int {
        $queries = 0;
        DB::listen(static function () use (&$queries): void {
            $queries++;
        });
        globalSearch('CNF-');

        return $queries;
    };
    $count(); // primo giro: cache di permessi, traduzioni, impostazioni
    $one = $count();
    $receive();
    $receive();
    $three = $count();

    Assert::assertSame($one, $three, $one.' query con 1 conferimento, '.$three.' con 3');
});
