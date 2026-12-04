<?php

declare(strict_types=1);

namespace App\Tests\E2E;

/**
 * La bulle vérifie les doublons dès son ouverture, avant tout clic : seule l'adresse d'une page web publique part alors
 * à Radar, sans son fragment. Une adresse locale, d'intranet ou de fichier n'est jamais envoyée.
 */
final class ExtensionPrivacyTest extends ExtensionTestCase
{
    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        // Trace les appels de la bulle, sans les modifier.
        $this->context->addInitScript(<<<'JS'
            if (location.protocol === 'file:') {
                window.apiCalls = [];
                const original = window.fetch.bind(window);
                window.fetch = (input, init) => {
                    window.apiCalls.push(String(input));

                    return original(input, init);
                };
            }
            JS);
    }

    public function testLocalIntranetAndFileAddressesAreNeverSentOnOpening(): void
    {
        $this->logIn();
        $key = $this->generateKey();
        $this->openPopup('http://localhost:8080/admin?token=secret');
        $this->pasteKey($key);

        foreach ([
            'http://localhost:8080/admin?token=secret',
            'http://intranet/rh',
            'http://192.168.1.10/',
            'file:///Users/moi/notes.txt',
        ] as $url) {
            $this->openPopup($url);
            $this->expect($this->page->locator('[data-test="extension-link-form"]'))->toBeVisible();

            self::assertSame([], $this->duplicateCalls(), $url);
        }
    }

    public function testPublicAddressIsCheckedWithoutItsFragment(): void
    {
        $this->logIn();
        $key = $this->generateKey();
        $url = 'https://example.com/e2e-confidentialite-' . uniqid() . '?page=2';
        $this->openPopup($url . '#jeton-dans-le-fragment');
        $this->pasteKey($key);
        $this->expect($this->page->locator('[data-test="extension-link-form"]'))->toBeVisible();

        $calls = $this->duplicateCalls();

        self::assertCount(1, $calls);
        self::assertStringEndsWith('/duplicate?url=' . rawurlencode($url), $calls[0] ?? '');
    }

    /** @return list<string> */
    private function duplicateCalls(): array
    {
        /** @var list<string> $calls */
        $calls = $this->page->evaluate('() => window.apiCalls');

        return array_values(array_filter(array_map(strval(...), $calls), static fn(string $call): bool => str_contains(
            $call,
            '/duplicate',
        )));
    }
}
