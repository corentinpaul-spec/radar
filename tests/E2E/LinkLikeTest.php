<?php

declare(strict_types=1);

namespace App\Tests\E2E;

use Playwright\Locator\LocatorInterface;

/** S'appuie sur les fixtures : claude-code a 1 « j'aime » (marie), aucun lien n'en a plus. */
final class LinkLikeTest extends E2ETestCase
{
    private const string TITLE = 'anthropics/claude-code';

    public function testLikeUpdatesTheCounterInPlaceAndLeadsTheLikedSort(): void
    {
        $this->logIn();
        // Marqueur effacé par un rechargement complet : seul le frame du bouton doit changer.
        $this->page->evaluate('() => { window.__noReload = true; }');
        $like = $this->card()->locator('[data-test="link-like"]');
        $this->expect($like)->toHaveAttribute('aria-pressed', 'false');
        $this->expect($like->locator('[data-test="link-like-count"]'))->toHaveText('1');

        $like->click();

        $this->expect($like)->toHaveAttribute('aria-pressed', 'true');
        $this->expect($like->locator('[data-test="link-like-count"]'))->toHaveText('2');
        self::assertTrue($this->page->evaluate('() => window.__noReload === true'));

        $this->page->locator('[data-test="sort-option"]')->filter(['hasText' => 'Plus appréciés'])->click();

        $this->expect($this->page)->toHaveURL(self::baseUrl() . '/?tri=liked');
        $this->expect($this->page->locator('[data-test="link-card"]')->first())->toContainText(self::TITLE);

        // Remise en l'état des fixtures, pour pouvoir relancer le test.
        $this->card()->locator('[data-test="link-like"]')->click();
        $this->expect($this->card()->locator('[data-test="link-like-count"]'))->toHaveText('1');
    }

    private function card(): LocatorInterface
    {
        return $this->page->locator('[data-test="link-card"]')->filter(['hasText' => self::TITLE]);
    }
}
