<?php

declare(strict_types=1);

use Modules\Roosko\Tests\TestCase;

use function Pest\Laravel\get;
use function Safe\file_get_contents;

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

test('la home inglese e\' in inglese', function (): void {
    get('/en')
        ->assertOk()
        ->assertSee('<html lang="en"', false)
        ->assertSeeText(__('roosko::module.panels.customer', [], 'en'))
        ->assertDontSeeText(__('roosko::module.panels.customer', [], 'it'));
});

test('le pagine di tema e moduli non usate rispondono 404, non 500', function (string $url): void {
    get($url)->assertNotFound()->assertSee(__('roosko::errors.404.title'));
})->with(['/it/articles', '/it/blog', '/it/categories', '/it/auth/password/reset', '/it/uno/due', '/de', '/de/auth/login']);

test('i file pubblici di altri progetti non tornano nella document root', function (string $file): void {
    expect(is_file(base_path('../public_html/'.$file)))->toBeFalse();
})->with(['data/tickets.json', 'manifest.json', 'sw.js', 'offline.html']);

test('robots.txt chiude il gestionale ai motori di ricerca', function (): void {
    expect((string) file_get_contents(base_path('../public_html/robots.txt')))->toMatch('/^User-agent: \*\nDisallow: \/$/m');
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
