<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Link;
use App\Repository\UserRepository;
use App\Service\LinkManager;

/** Liens partagés depuis l'app iPhone : badge, filtre « À classer » et premier classement. */
final class LinkClassifyTest extends LinkWebTestCase
{
    public function testUnclassifiedLinkIsFlaggedFilteredAndSearchableButInNoCategory(): void
    {
        $client = $this->loggedClient();
        $run = uniqid();
        $link = $this->sharedFromIphone('https://example.com/iphone-' . $run);
        $this->submit($client, [
            'url' => 'https://example.com/classe-' . $run,
            'categories' => [$this->categoryId('IA')],
        ]);

        $client->request('GET', '/?q=' . $run);
        self::assertSelectorCount(2, '[data-test="link-card"]');
        self::assertSelectorCount(1, '[data-test="link-unclassified"]');
        self::assertSelectorExists(sprintf('[data-test="link-classify"][href="/liens/%d/classer"]', $link->getId()));
        self::assertSelectorTextContains('[data-test="filter-unclassified"] [data-test="filter-count"]', '1');

        $client->request('GET', '/?a-classer=1&q=' . $run);
        self::assertSelectorCount(1, '[data-test="link-card"]');
        self::assertSelectorExists('[data-test="link-card"] [data-test="link-unclassified"]');
        self::assertSelectorExists('[data-test="filter-unclassified"][aria-current="true"]');

        $client->request('GET', sprintf('/categories/%d?q=%s', $this->categoryId('IA'), $run));
        self::assertSelectorCount(1, '[data-test="link-card"]');
        self::assertSelectorNotExists('[data-test="link-unclassified"]');
    }

    public function testFilterChipIsHiddenWithoutUnclassifiedLink(): void
    {
        $client = $this->loggedClient();

        $client->request('GET', '/?q=' . uniqid('aucun-'));

        self::assertSelectorNotExists('[data-test="filter-unclassified"]');
    }

    public function testClassifyingPublishesTheLinkInItsCategoriesAndAnnouncesIt(): void
    {
        $client = $this->loggedClient();
        $link = $this->sharedFromIphone('https://example.com/iphone-' . uniqid());
        $created = $this->createCategory('Classée ' . uniqid());

        $this->submit(
            $client,
            ['categories' => [$this->categoryId('IA'), $created]],
            sprintf('/liens/%d/classer', $link->getId()),
            'link_classification',
        );

        self::assertResponseRedirects('/');
        self::assertNotificationCount(1);
        $classified = $this->linkByUrl($link->getUrl());
        self::assertFalse($classified->isUnclassified());
        self::assertCount(2, $classified->getCategories());
        self::assertNotNull($classified->getAnnouncedAt());
        $client->followRedirect();
        self::assertSelectorTextContains('[role="alert"]', 'Lien classé.');
    }

    public function testClassifyingRequiresACategory(): void
    {
        $client = $this->loggedClient();
        $link = $this->sharedFromIphone('https://example.com/iphone-' . uniqid());

        $this->submit($client, [], sprintf('/liens/%d/classer', $link->getId()), 'link_classification');

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('[data-test="classify-categories"]', 'Choisissez au moins une catégorie');
        self::assertTrue($this->linkByUrl($link->getUrl())->isUnclassified());
    }

    public function testAlreadyClassifiedLinkIsNotOfferedAgain(): void
    {
        $client = $this->loggedClient();
        $url = 'https://example.com/classe-' . uniqid();
        $this->submit($client, ['url' => $url, 'categories' => [$this->categoryId('IA')]]);

        $client->request('GET', sprintf('/liens/%d/classer', $this->linkByUrl($url)->getId()));

        self::assertResponseRedirects('/');
    }

    public function testAnonymousVisitorIsSentToLogin(): void
    {
        $client = self::createClient();
        $link = $this->sharedFromIphone('https://example.com/iphone-' . uniqid());

        $client->request('GET', sprintf('/liens/%d/classer', $link->getId()));

        self::assertResponseRedirects('/login');
    }

    private function sharedFromIphone(string $url): Link
    {
        $users = self::getContainer()->get(UserRepository::class);
        self::assertInstanceOf(UserRepository::class, $users);
        $poster = $users->findOneBy(['email' => 'admin@example.com']);
        self::assertNotNull($poster);
        $manager = self::getContainer()->get(LinkManager::class);
        self::assertInstanceOf(LinkManager::class, $manager);

        return $manager->collect($url, $poster);
    }
}
