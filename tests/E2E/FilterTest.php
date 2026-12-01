<?php

declare(strict_types=1);

namespace App\Tests\E2E;

/**
 * Barre de filtres du fil, sur les liens des fixtures (aucun lien du catalogue E2E consommé).
 */
final class FilterTest extends E2ETestCase
{
    public function testTypeChipFiltersTheListAndSurvivesTheSearch(): void
    {
        $this->logIn();
        $this->openFilters();

        $this->page->locator('[data-test="filter-type"][href="/?type=github"]')->click();

        $this->expect($this->page)->toHaveURL(self::baseUrl() . '/?type=github');
        $this->expect($this->page->locator('h1'))->toHaveText('Dépôts GitHub');
        $types = $this->page->locator('[data-test="link-card"] [data-test="link-type"]');
        $this->expect($types->first())->toHaveText('Dépôt GitHub');
        self::assertSame(['Dépôt GitHub'], $this->page->evaluate(<<<'JS'
            () => [...new Set([...document.querySelectorAll('[data-test="link-card"] [data-test="link-type"]')].map((type) => type.textContent.trim()))]
            JS));
        $this->expect($this->page->locator('[data-test="filter-type"][aria-current="true"]'))->toBeVisible();
        $this->closeFilters();

        $this->page->locator('[data-test="topbar-search"]')->fill('anthropics');
        $this->expect($this->page->locator('[data-test="link-count"]'))->toContainText('pour « anthropics »');
        $this->expect($this->page->locator('h1'))->toHaveText('Dépôts GitHub');
        self::assertSame(
            ['anthropics', 'github'],
            $this->page->evaluate("['q', 'type'].map((name) => new URL(location.href).searchParams.get(name))"),
        );

        $this->page->locator('[data-test="filters-reset"]')->click();
        $this->expect($this->page)->toHaveURL(self::baseUrl() . '/');
        $this->expect($this->page->locator('h1'))->toHaveText('Tous les liens');
    }

    public function testDrawerNarrowsCategoriesAndClosesWithEscape(): void
    {
        $this->logIn();
        $this->openFilters();
        $categories = $this->page->locator('[data-test="filter-category"][href^="/categories/"]');
        $name = trim((string) $categories->first()->locator('[data-test="filter-label"]')->textContent());

        $this->page->locator('[data-test="filter-category-query"]')->fill($name);

        $shown = $this->page->locator('[data-test="filter-category"][href^="/categories/"]:not([hidden])');
        $this->expect($shown->first())->toContainText($name);
        $this->expect($shown->filter(['hasNotText' => $name]))->toHaveCount(0);

        $this->page->keyboard()->press('Escape');
        $this->expect($this->page->locator('[data-test="filters"]'))->toBeHidden();
    }

    public function testChainingFiltersKeepsTheDrawerStill(): void
    {
        $this->logIn();
        // Même document d'un bout à l'autre (navigation Turbo) : les compteurs survivent aux pages
        $this->page->evaluate(<<<'JS'
            () => {
                window.viewTransitions = 0;
                window.loads = 0;
                const start = document.startViewTransition.bind(document);
                document.startViewTransition = (update) => { window.viewTransitions++; return start(update); };
                document.addEventListener('turbo:load', () => window.loads++);
            }
            JS);
        $this->openFilters();

        // Aller puis retour : la seconde visite vise une page déjà dans le cache de Turbo
        $visits = [
            ['/?type=github', 'Dépôts GitHub'],
            ['/',             'Tous les liens'],
        ];
        foreach ($visits as $index => [$href, $title]) {
            $this->page->locator(sprintf('[data-test="filter-type"][href="%s"]', $href))->click();
            $this->page->waitForFunction(sprintf('window.loads === %d', $index + 1));

            $this->expect($this->page->locator('h1'))->toHaveText($title);
            $this->expect($this->page->locator('[data-test="filters"]'))->toBeVisible();
            self::assertFalse($this->page->evaluate(
                "document.getAnimations().some((animation) => 'radar-card-in' === animation.animationName)",
            ));
        }
        self::assertSame(0, $this->page->evaluate('window.viewTransitions'));
    }

    public function testPhoneUsesTheFloatingAddButton(): void
    {
        $this->logIn();
        $this->page->setViewportSize(390, 844);
        $this->page->goto('/');

        $this->expect($this->page->locator('[data-test="add-link"]'))->toBeHidden();
        $this->page->locator('[data-test="add-link-fab"]')->click();

        $this->expect($this->page->locator('[data-test="link-modal"] [data-test="link-url"]'))->toBeVisible();
    }
}
