<?php

declare(strict_types=1);

namespace App\Tests\E2E;

/**
 * Famille « skill » sur une vidéo des fixtures, qui n'en est pas une : le scénario la laisse démarquée par un membre.
 */
final class SkillTest extends E2ETestCase
{
    private const string SEARCH = 'gv0WHhKelSE';

    public function testMemberMarksALinkFiltersOnSkillsThenUnmarksIt(): void
    {
        $this->logIn();
        $this->page->goto('/?q=' . self::SEARCH);
        $card = $this->page->locator('[data-test="link-card"]');
        $this->expect($card)->toHaveCount(1);
        if ($card->locator('[data-test="link-skill"]')->count() > 0) {
            $card->locator('[data-test="link-skill-toggle"]')->click();
            $this->expect($card->locator('[data-test="link-skill"]'))->toHaveCount(0);
        }

        $card->locator('[data-test="link-skill-toggle"]')->click();

        $this->expect($card->locator('[data-test="link-skill"]'))->toBeVisible();
        $this->expect($this->page)->toHaveURL(self::baseUrl() . '/?q=' . self::SEARCH);

        $this->openFilters();
        // Skills IA et Autres sont cochées par défaut : décocher Autres ne garde que les skills
        $this->page
            ->locator('[data-test="filter-family"][href="/?q=' . self::SEARCH . '&famille%5B0%5D=skill"]')
            ->click();

        $this->expect($this->page)->toHaveURL(self::baseUrl() . '/?q=' . self::SEARCH . '&famille%5B0%5D=skill');
        $this->expect($this->page->locator('h1'))->toHaveText('Skills IA');
        $this->closeFilters();
        $this->expect($card)->toHaveCount(1);

        $card->locator('[data-test="link-skill-toggle"]')->click();

        $this->expect($card)->toHaveCount(0);
        $this->expect($this->page)->toHaveURL(self::baseUrl() . '/?q=' . self::SEARCH . '&famille%5B0%5D=skill');
    }
}
