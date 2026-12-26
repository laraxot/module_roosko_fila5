<?php

declare(strict_types=1);

use Modules\Roosko\Tests\TestCase;

use function Pest\Laravel\get;

uses(TestCase::class);

test('la home di ogni lingua porta ai login dei pannelli, non al tema pubblico', function (): void {
    get('/it')
        ->assertOk()
        ->assertSee(route('filament.roosko::admin.auth.login'), false)
        ->assertSee(route('filament.roosko::customer.auth.login'), false)
        ->assertDontSee('Prediction market');
});

test('le due scelte della home e i login dei pannelli usano lo stesso nome d\'area', function (): void {
    app()->setLocale('it');
    $staff = __('roosko::module.panels.admin');
    $customer = __('roosko::module.panels.customer');

    expect($staff)->toBe('Personale dell\'impianto')
        ->and($customer)->toBe('Area clienti');

    get('/it')->assertOk()->assertSeeText($staff)->assertSeeText($customer);
    get(route('filament.roosko::admin.auth.login'))->assertOk()->assertSeeText($staff);
    get(route('filament.roosko::customer.auth.login'))->assertOk()->assertSeeText($customer)->assertDontSeeText($staff);
});

test('login e registrazione del tema portano al pannello: nessuna registrazione libera', function (): void {
    get('/it/auth/login')->assertRedirect(route('filament.roosko::admin.auth.login'));
    get('/it/auth/register')->assertRedirect(route('roosko.public.home', ['lang' => 'it']));
});

test('le pagine d\'errore sono quelle di Roosko', function (): void {
    // Un URL senza lingua passa prima da Cms RedirectUnlocalizedPathAction: la pagina "pigliatutto" del tema
    // ([container0]) combacia con qualsiasi percorso, quindi c'e' un 302 verso /{lingua}/... e il 404 arriva li'.
    // Conta la pagina finale: un 404 con la grafica e i testi di Roosko.
    $this->followingRedirects()
        ->get('/pagina-che-non-esiste-'.bin2hex(random_bytes(3)))
        ->assertNotFound()
        ->assertSee(__('roosko::errors.404.title'))
        ->assertDontSee('Predict');
});
