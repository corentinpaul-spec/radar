<?php

declare(strict_types=1);

namespace App\Tests\E2E;

/**
 * Modale ouverte : la molette sur le fond assombri ne fait plus défiler la page dessous, seule la modale garde sa barre.
 */
final class ModalScrollLockTest extends E2ETestCase
{
    public function testPageBehindTheFilterDrawerDoesNotScroll(): void
    {
        $this->logIn();
        $this->page->setViewportSize(1280, 720);
        $this->openFilters();

        // À gauche du tiroir, collé au bord droit
        $this->assertWheelDoesNotScroll(200);

        $this->closeFilters();
        $this->page->mouse()->wheel(0, 800);
        $this->page->waitForFunction('scrollY > 0');
    }

    public function testPageBehindTheAddLinkModalDoesNotScroll(): void
    {
        $this->logIn();
        $this->page->setViewportSize(1280, 720);
        $this->page->click('[data-test="add-link"]');
        $this->expect($this->page->locator('[data-test="link-modal"] [data-test="link-url"]'))->toBeVisible();

        // À gauche de la modale centrée
        $this->assertWheelDoesNotScroll(50);
    }

    private function assertWheelDoesNotScroll(float $x): void
    {
        $before = (int) $this->page->evaluate('Math.round(scrollY)');
        $this->page->mouse()->move($x, 400);
        $this->page->mouse()->wheel(0, 800);
        usleep(300_000); // laisse au défilement le temps de se produire s'il n'était pas bloqué

        self::assertSame($before, (int) $this->page->evaluate('Math.round(scrollY)'));
    }
}
