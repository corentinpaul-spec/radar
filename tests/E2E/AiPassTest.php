<?php

declare(strict_types=1);

namespace App\Tests\E2E;

/**
 * Le serveur de dev appelle la vraie IA (Ollama) : le lancement d'un passage, lent et qui applique des fusions, est
 * couvert par `AdminAiPassControllerTest`. Ici, l'accès au bouton et au journal depuis la liste des liens.
 */
final class AiPassTest extends E2ETestCase
{
    public function testPermanentAdminReachesTheLaunchButtonAndTheJournalFromTheLinkList(): void
    {
        $this->logIn();

        $this->page->goto('/admin/liens');
        $this->expect($this->page->locator('[data-test="ai-pass-launch"]'))->toBeVisible();
        $this->page->locator('[data-test="ai-pass-journal"]')->click();

        $this->expect($this->page)->toHaveURL(self::baseUrl() . '/admin/passages');
        $this->expect($this->page->locator('[data-test="admin-tab"][aria-current="page"]'))->toHaveText('Passages IA');
        $this->expect($this->page->locator('[data-test="ai-pass-launch"]'))->toBeVisible();
        $this->expect($this->page->locator('[data-test="ai-pass-list"], [data-test="ai-pass-empty"]'))->toBeVisible();

        if (0 === $this->page->locator('[data-test="ai-pass-link"]')->count()) {
            return;
        }

        $this->page->locator('[data-test="ai-pass-link"]')->first()->click();
        $this->expect($this->page->locator('[data-test="ai-pass-entries"]'))->toBeVisible();
        $this->page->locator('[data-test="ai-pass-back"]')->click();
        $this->expect($this->page)->toHaveURL(self::baseUrl() . '/admin/passages');
    }
}
