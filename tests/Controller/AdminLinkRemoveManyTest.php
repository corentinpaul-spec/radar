<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Link;
use App\Repository\AdminLinkRepository;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\DomCrawler\Crawler;

final class AdminLinkRemoveManyTest extends AdminLinkListWebTestCase
{
    public function testOnlyThePermanentAdminConfirmsOrRemovesASelection(): void
    {
        $client = $this->statusAdminClient();
        $link = $this->listed($this->marker());
        $this->assertRefused($client, $link);
        $this->assertRefused($this->memberClient($client), $link);

        self::assertNotNull($this->find((int) $link->getId()));
    }

    public function testConfirmationListsCountAndTitlesWithoutRemovingAnything(): void
    {
        $client = $this->loggedClient();
        $token = $this->marker();
        $titled = $this->listed($token, ['title' => 'Un lien titré']);
        $untitled = $this->listed($token);

        $crawler = $this->confirm($client, [$titled, $untitled], 'annonce=0&q=' . $token);

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains(
            '[data-test="admin-link-remove-many-title"]',
            'Supprimer définitivement 2 liens',
        );
        $items = $crawler
            ->filter('[data-test="admin-link-remove-many-item"]')
            ->each(static fn(Crawler $item): string => $item->text());
        self::assertCount(2, $items);
        self::assertStringContainsString('Un lien titré', implode(' ', $items));
        self::assertStringContainsString($untitled->getUrl(), implode(' ', $items));
        self::assertSame(
            sprintf('/admin/liens?q=%s&annonce=0', $token),
            $crawler->filter('[data-test="admin-link-remove-many-cancel"]')->attr('href'),
        );
        self::assertNotNull($this->find((int) $titled->getId()));
        self::assertNotNull($this->find((int) $untitled->getId()));
    }

    public function testRemovesTheSelectionAndGoesBackToTheSameList(): void
    {
        $client = $this->loggedClient();
        $token = $this->marker();
        $first = $this->listed($token, ['title' => 'Premier', 'announcedAt' => '-1 day']);
        $second = $this->listed($token, ['title' => 'Second']);
        $kept = $this->listed($token, ['title' => 'Conservé']);
        $firstId = (int) $first->getId();
        $secondId = (int) $second->getId();

        $crawler = $this->confirm($client, [$first, $second], 'tri=annonce&q=' . $token);
        $client->submit($crawler->filter('[data-test="admin-link-remove-many-form"]')->form());

        self::assertResponseRedirects(sprintf('/admin/liens?q=%s&tri=annonce', $token));
        self::assertNotificationCount(0);
        self::assertNull($this->find($firstId));
        self::assertNull($this->find($secondId));
        $crawler = $client->followRedirect();
        self::assertSelectorTextContains('body', '2 liens supprimés.');
        self::assertSame([(int) $kept->getId()], $this->rowIds($crawler));

        $client->request('GET', sprintf('/liens/%d', $firstId));
        self::assertResponseStatusCodeSame(404);
        $client->request('GET', '/?q=Premier+' . $token);
        self::assertSelectorNotExists(sprintf('#link-card-%d', $firstId));
    }

    public function testLinkRemovedMeanwhileIsIgnoredAndNotCounted(): void
    {
        $client = $this->loggedClient();
        $token = $this->marker();
        $gone = $this->listed($token);
        $kept = $this->listed($token);

        $crawler = $this->confirm($client, [$gone, $kept], 'q=' . $token);
        $this->remove((int) $gone->getId());
        $client->submit($crawler->filter('[data-test="admin-link-remove-many-form"]')->form());

        $client->followRedirect();
        self::assertSelectorTextContains('body', '1 lien supprimé.');
        self::assertNull($this->find((int) $kept->getId()));
    }

    public function testEmptySelectionGoesBackToTheList(): void
    {
        $client = $this->loggedClient();

        $client->request('GET', '/admin/liens/suppression?annonce=0');

        self::assertResponseRedirects('/admin/liens?annonce=0');
        $client->followRedirect();
        self::assertSelectorTextContains('body', 'Sélectionnez au moins un lien à supprimer.');
    }

    public function testRefusesRemovalWithoutValidToken(): void
    {
        $client = $this->loggedClient();
        $link = $this->listed($this->marker());

        $client->request('POST', '/admin/liens/suppression', [
            '_token' => 'invalide',
            'ids' => [(string) $link->getId()],
        ]);

        self::assertResponseRedirects('/login');
        self::assertNotNull($this->find((int) $link->getId()));
    }

    public function testRefusesMalformedOrOversizedSelection(): void
    {
        $client = $this->loggedClient();

        $client->request('GET', '/admin/liens/suppression?ids[]=abc');
        self::assertResponseStatusCodeSame(400);

        $ids = implode('&', array_map(
            static fn(int $id): string => 'ids[]=' . $id,
            range(1, AdminLinkRepository::PER_PAGE + 1),
        ));
        $client->request('GET', '/admin/liens/suppression?' . $ids);
        self::assertResponseStatusCodeSame(400);
    }

    private function assertRefused(KernelBrowser $client, Link $link): void
    {
        $client->request('GET', '/admin/liens/suppression?ids[]=' . (int) $link->getId());
        self::assertResponseStatusCodeSame(403);
        $client->request('POST', '/admin/liens/suppression', ['ids' => [(string) $link->getId()]]);
        self::assertResponseStatusCodeSame(403);
    }

    /** @param list<Link> $links */
    private function confirm(KernelBrowser $client, array $links, string $query): Crawler
    {
        $ids = array_map(static fn(Link $link): string => 'ids[]=' . (int) $link->getId(), $links);

        return $client->request('GET', sprintf('/admin/liens/suppression?%s&%s', $query, implode('&', $ids)));
    }
}
