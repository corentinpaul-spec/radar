<?php

declare(strict_types=1);

namespace App\Tests\E2E;

/**
 * Grille de cartes du fil : chaque carte reste dans la colonne de sa position, sous la précédente de cette colonne.
 */
final class MasonryTest extends E2ETestCase
{
    public function testCardsKeepReadingOrderColumnByColumn(): void
    {
        $this->logIn();
        $this->page->setViewportSize(2000, 1100);
        $this->page->goto('/');
        $this->expect($this->page->locator('[data-test="link-card"]')->nth(12))->toBeVisible();
        $this->assertColumnByColumn();

        // En rétrécissant, les colonnes en trop disparaissent au lieu de rester en colonnes implicites
        $this->page->setViewportSize(1100, 1100);
        $this->page->waitForFunction('1100 === innerWidth');
        $this->assertColumnByColumn();
    }

    private function assertColumnByColumn(): void
    {
        // Pour chaque carte : [colonne attendue, colonne réelle, haut, bas de la carte au-dessus, plus étroite que le minimum de la grille (17,5rem)]
        /** @var list<array{int, int, int, int|null, bool}> $placements */
        $placements = $this->page->evaluate(<<<'JS'
            () => {
                const grid = document.querySelector('[data-test="link-list"]');
                const columns = getComputedStyle(grid).gridTemplateColumns.split(' ').length;
                const items = [...grid.querySelectorAll('[data-masonry-target="item"]')].map((item) => item.getBoundingClientRect());
                const lefts = items.slice(0, columns).map((rect) => Math.round(rect.left));

                return items.map((rect, index) => [
                    index % columns,
                    lefts.indexOf(Math.round(rect.left)),
                    Math.round(rect.top),
                    index < columns ? null : Math.round(items[index - columns].bottom),
                    rect.width < 280,
                ]);
            }
            JS);

        foreach ($placements as $index => [$expected, $actual, $top, $above, $narrow]) {
            self::assertSame($expected, $actual, sprintf('Carte %d hors de sa colonne', $index + 1));
            self::assertFalse($narrow, sprintf('Carte %d écrasée par des colonnes en trop', $index + 1));
            if (null !== $above) {
                self::assertGreaterThanOrEqual($above, $top, sprintf('Carte %d chevauche celle du dessus', $index + 1));
            }
        }
    }
}
