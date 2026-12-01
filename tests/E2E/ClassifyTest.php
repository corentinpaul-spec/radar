<?php

declare(strict_types=1);

namespace App\Tests\E2E;

/** Lien partagé depuis l'app iPhone : il arrive « à classer », puis un membre le classe depuis la carte. */
final class ClassifyTest extends E2ETestCase
{
    public function testMemberClassifiesALinkSharedFromTheIphone(): void
    {
        $this->logIn();
        // Adresse unique plutôt qu'un lien du catalogue : le test ne dépend pas de son épuisement.
        $url = 'https://example.com/partage-iphone-' . uniqid();
        $this->shareFromIphone($url);

        $this->page->goto('/?a-classer=1&q=' . rawurlencode($url));
        $this->expect($this->page->locator('[data-test="filter-unclassified"][aria-current="true"]'))->toHaveCount(1);
        $card = $this->page->locator('[data-test="link-card"]');
        $this->expect($card)->toHaveCount(1);
        $this->expect($card->locator('[data-test="link-unclassified"]'))->toBeVisible();

        $card->locator('[data-test="link-classify"]')->click();
        $modal = $this->page->locator('[data-test="link-modal"]');
        $this->expect($modal->locator('h1'))->toHaveText('Classer ce lien');
        $this->expect($modal->locator('[data-test="classify-url"]'))->toHaveText($url);
        $modal->locator('[data-test="classify-categories"] > div > label')->first()->click();
        $category = 'Classée en E2E ' . uniqid();
        $modal->locator('[data-test="category-query"]')->fill($category);
        $modal->locator('[data-test="category-create"]')->click();
        $this->expect($modal->locator(sprintf(
            '[data-test="category-pill"]:has-text("%s") input',
            $category,
        )))->toBeChecked();
        $modal->locator('[data-test="classify-submit"]')->click();

        $this->expect($modal)->toBeHidden();
        $this->expect($this->page->locator('[role="alert"]'))->toContainText('Lien classé.');
        $this->page->goto('/?q=' . rawurlencode($url));
        $card = $this->page->locator('[data-test="link-card"]');
        $this->expect($card->locator('[data-test="link-unclassified"]'))->toHaveCount(0);
        $this->expect($card->locator(sprintf('[data-test="link-category"]:has-text("%s")', $category)))->toHaveCount(1);
    }

    /** Ce que fait l'entrée « Radar » du menu Partager : un POST avec la clé personnelle, sans catégorie. */
    private function shareFromIphone(string $url): void
    {
        $this->page->goto('/extension');
        $this->page->locator('[data-test="extension-key-generate"]')->click();
        $value = $this->page->locator('[data-test="extension-key-value"]');
        $this->expect($value)->toBeVisible();

        self::assertSame(201, $this->page->evaluate(
            <<<'JS'
                async ([key, url]) => (await fetch('/api/extension/shared-links', {
                    method: 'POST',
                    headers: {
                        Authorization: `Bearer ${key}`,
                        Accept: 'application/ld+json',
                        'Content-Type': 'application/ld+json',
                    },
                    body: JSON.stringify({ text: `Vu sur l'iPhone ${url}` }),
                })).status
                JS,
            [trim((string) $value->textContent()), $url],
        ));
    }
}
