<?php

declare(strict_types=1);

namespace App\Tests\E2E;

final class AdminLinkListTest extends E2ETestCase
{
    public function testPermanentAdminRemovesTheDisplayedSelectionAndKeepsTheFilters(): void
    {
        $this->logIn();
        $marker = uniqid('e2e-lot-');
        $this->addLink(sprintf('https://example.com/%s/a', $marker));
        $this->addLink(sprintf('https://example.com/%s/b', $marker));

        $this->page->goto('/admin/liens?q=' . $marker);
        $this->expect($this->page->locator('[data-test="admin-link-total"]'))->toHaveText('2 liens');
        $remove = $this->page->locator('[data-test="admin-link-remove-selection"]');
        $this->expect($remove)->toBeDisabled();

        $this->page->locator('[data-test="admin-link-select-all"]')->check();
        $this->expect($this->page->locator('[data-test="admin-link-select"]:checked'))->toHaveCount(2);
        $this->expect($this->page->locator('[data-test="admin-link-selected-count"]'))->toHaveText('2 sélectionnés');
        $remove->click();

        $this->expect($this->page->locator('[data-test="admin-link-remove-many-title"]'))->toContainText('2 liens');
        $this->expect($this->page->locator('[data-test="admin-link-remove-many-item"]'))->toHaveCount(2);
        $this->page->locator('[data-test="admin-link-remove-many-submit"]')->click();

        $this->expect($this->page)->toHaveURL(self::baseUrl() . '/admin/liens?q=' . $marker);
        $this->expect($this->page->locator('[role="alert"]'))->toContainText('2 liens supprimés.');
        $this->expect($this->page->locator('[data-test="admin-link-empty"]'))->toBeVisible();
        $this->expect($this->page->locator('[data-test="admin-link-filter-q"]'))->toHaveValue($marker);
    }

    private function addLink(string $url): void
    {
        $this->page->goto('/');
        $this->page->locator('[data-test="add-link"]')->click();
        $modal = $this->page->locator('[data-test="link-modal"]');
        $this->expect($modal)->toBeVisible();
        $modal->locator('[data-test="link-url"]')->fill($url);
        $modal->locator('[data-test="link-categories"] > div > label')->first()->click();
        $modal->locator('[data-test="link-submit"]')->click();
        $this->expect($modal)->toBeHidden();
    }
}
