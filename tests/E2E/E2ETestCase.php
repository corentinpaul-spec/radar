<?php

declare(strict_types=1);

namespace App\Tests\E2E;

use PHPUnit\Framework\TestCase;
use Playwright\Configuration\PlaywrightConfigBuilder;
use Playwright\Testing\PlaywrightTestCaseTrait;

/**
 * Tests E2E sur le serveur lancé (`make serve`), base URL surchargeable via PLAYWRIGHT_BASE_URL.
 */
abstract class E2ETestCase extends TestCase
{
    use PlaywrightTestCaseTrait;

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        // Config lue depuis l'environnement (PW_HEADLESS=0 pour le mode visible).
        $this->setUpPlaywright(customConfig: PlaywrightConfigBuilder::fromEnv()->build());

        // Le trait crée un contexte sans options : on le remplace pour la base URL et le certificat local.
        $this->context->close();
        $this->context = $this->browser->newContext([
            'baseURL' => self::baseUrl(),
            'ignoreHTTPSErrors' => true,
        ]);
        // Dépliée, la barre de profiler du dev recouvre le bas de l'écran dès que son contenu arrive, et intercepte les clics.
        // Limité à Radar : le script s'exécute aussi dans les popups, où toucher à localStorage empêche leur ouverture.
        $this->context->addInitScript(sprintf("if (%s === location.origin) { localStorage.setItem('symfony/profiler/toolbar/displayState', 'closed'); }", json_encode(
            self::baseUrl(),
            JSON_THROW_ON_ERROR,
        )));
        $this->page = $this->context->newPage();
    }

    #[\Override]
    protected function tearDown(): void
    {
        $this->tearDownPlaywright();
        parent::tearDown();
    }

    protected static function baseUrl(): string
    {
        $baseUrl = getenv('PLAYWRIGHT_BASE_URL');

        return false === $baseUrl || '' === $baseUrl ? 'https://radar.wip' : rtrim($baseUrl, characters: '/');
    }

    protected function logIn(): void
    {
        $this->page->goto('/login');
        $this->page->locator('input[name="_username"]')->fill('admin@example.com');
        $this->page->locator('input[name="_password"]')->fill('password');
        $this->page->click('button[type="submit"]');
        $this->expect($this->page)->toHaveURL(self::baseUrl() . '/');
    }

    /** Tiroir des filtres : il reste ouvert d'une page à l'autre tant qu'on clique sur ses pastilles. */
    protected function openFilters(): void
    {
        $this->page->locator('[data-test="filters-open"]')->click();
        $this->expect($this->page->locator('[data-test="filters"]'))->toBeVisible();
    }

    protected function closeFilters(): void
    {
        $this->page->locator('[data-test="filters-close"]')->click();
        $this->expect($this->page->locator('[data-test="filters"]'))->toBeHidden();
    }

    /** Premier vrai lien du catalogue pas encore dans Radar (la recherche porte aussi sur l'adresse), filtré par début d'adresse. */
    protected function freeRealLink(string $prefix = ''): string
    {
        foreach (RealLinks::URLS as $url) {
            if (!str_starts_with($url, $prefix)) {
                continue;
            }

            $this->page->goto('/?q=' . rawurlencode($url));
            $this->expect(
                $this->page->locator('[data-test="search-empty"], [data-test="link-card"]')->first(),
            )->toBeVisible();

            if (0 < $this->page->locator('[data-test="search-empty"]')->count()) {
                return $url;
            }
        }

        self::markTestSkipped('Catalogue de liens E2E épuisé : relancer `make db-reset`.');
    }
}
