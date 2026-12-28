<?php

declare(strict_types=1);

use Filament\Facades\Filament;
use Filament\Panel;
use Modules\Roosko\Tests\TestCase;
use Webmozart\Assert\Assert;

uses(TestCase::class);

/*
 * La pagina del profilo sta fuori dal tenant: col layout completo il menu chiedeva l'URL di un tenant assente e il
 * cliente riceveva un 500 al posto di password e verifica in due passaggi (laraxot/base_roosko_fila5#37).
 */
test('il profilo dell\'area clienti usa il layout semplice, quello dell\'impianto il completo', function (): void {
    $customer = Filament::getPanel('roosko::customer');
    $plant = Filament::getPanel('roosko::admin');
    Assert::isInstanceOf($customer, Panel::class);
    Assert::isInstanceOf($plant, Panel::class);

    expect($customer->isProfilePageSimple())->toBeTrue()
        ->and($plant->isProfilePageSimple())->toBeFalse();
});
