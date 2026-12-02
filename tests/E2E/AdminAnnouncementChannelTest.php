<?php

declare(strict_types=1);

namespace App\Tests\E2E;

use Playwright\Locator\LocatorInterface;

/**
 * Tourne sur la base de dev : il y déclare un channel par défaut s'il n'en existe pas (il ne se supprime pas), puis remet
 * le routage YouTube sur le channel par défaut et supprime le channel qu'il a ajouté.
 * « Tester » n'y figure pas : en dev, Google Chat n'est pas simulé (couvert par `AdminAnnouncementChannelControllerTest`).
 */
final class AdminAnnouncementChannelTest extends E2ETestCase
{
    public function testAdminAddsAChannelAndRoutesYouTubeVideosToIt(): void
    {
        $name = uniqid('Vidéos e2e ');
        $this->logIn();
        $this->page->click('[data-test="user-menu-toggle"]');
        $this->page->locator('[data-test="nav-channels"]')->click();
        $this->expect($this->page->locator('[data-test="channel-form"]'))->toBeVisible();
        if (0 < $this->page->locator('[data-test="channel-default-missing"]')->count()) {
            $this->addChannel(uniqid('Défaut e2e '), 'DEFAUT');
            $this->expect($this->page->locator('[data-test="channel-default"]'))->toBeVisible();
        }

        $this->addChannel($name, 'E2E');

        $this->expect($this->page)->toHaveURL(self::baseUrl() . '/channels');
        $this->expect($this->row($name))->toContainText('spaces/E2E');
        $this->expect($this->page->locator('[data-test="channel-list"]'))->not()->toContainText('jeton-e2e');

        $this->page->locator('[data-test="routing-youtube"]')->selectOption(['label' => $name]);
        $this->page->locator('[data-test="routing-submit"]')->click();
        $this->expect($this->page->locator('[role="alert"]'))->toContainText('Routage des annonces enregistré.');
        $this->expect($this->page->locator('[data-test="routing-youtube"] option:checked'))->toHaveText($name);

        $this->row($name)->locator('[data-test="channel-remove"]')->click();
        $this->expect($this->page->locator('[role="alert"]'))->toContainText('sert encore au routage (Vidéo YouTube)');

        $this->page->locator('[data-test="routing-youtube"]')->selectOption(['value' => '']);
        $this->page->locator('[data-test="routing-submit"]')->click();
        $this->expect($this->page->locator('[role="alert"]'))->toContainText('Routage des annonces enregistré.');
        $this->row($name)->locator('[data-test="channel-remove"]')->click();
        $this->expect($this->page->locator('[role="alert"]'))->toContainText(sprintf(
            'Channel « %s » supprimé.',
            $name,
        ));
    }

    private function addChannel(string $name, string $googleSpace): void
    {
        $this->page->locator('[data-test="channel-name"]')->fill($name);
        $this->page
            ->locator('[data-test="channel-url"]')
            ->fill(sprintf(
                'https://chat.googleapis.com/v1/spaces/%s/messages?key=cle-e2e&token=jeton-e2e',
                $googleSpace,
            ));
        $this->page->locator('[data-test="channel-submit"]')->click();
    }

    private function row(string $name): LocatorInterface
    {
        // `filter()` et non l'option `hasText` de `locator()` : Playwright PHP perd cette option au chaînage suivant.
        return $this->page->locator('[data-test="channel-row"]')->filter(['hasText' => $name]);
    }
}
