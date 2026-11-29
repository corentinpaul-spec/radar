<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Repository\AdminLinkRepository;

final class AdminLinkSortTest extends AdminLinkListWebTestCase
{
    public function testSortsByAdditionDateBothWays(): void
    {
        $client = $this->loggedClient();
        $token = $this->marker();
        $old = $this->listed($token, ['postedAt' => '2026-01-01']);
        $recent = $this->listed($token, ['postedAt' => '2026-06-01']);

        $crawler = $client->request('GET', '/admin/liens?q=' . $token);
        self::assertSame([(int) $recent->getId(), (int) $old->getId()], $this->rowIds($crawler));

        $crawler = $client->request('GET', sprintf('/admin/liens?q=%s&croissant=1', $token));
        self::assertSame([(int) $old->getId(), (int) $recent->getId()], $this->rowIds($crawler));
    }

    public function testSortsByAnnouncementWithNeverAnnouncedLast(): void
    {
        $client = $this->loggedClient();
        $token = $this->marker();
        $never = $this->listed($token);
        $early = $this->listed($token, ['announcedAt' => '2026-01-01']);
        $late = $this->listed($token, ['announcedAt' => '2026-06-01']);

        $crawler = $client->request('GET', sprintf('/admin/liens?q=%s&tri=annonce', $token));
        self::assertSame([(int) $late->getId(), (int) $early->getId(), (int) $never->getId()], $this->rowIds($crawler));

        $crawler = $client->request('GET', sprintf('/admin/liens?q=%s&tri=annonce&croissant=1', $token));
        self::assertSame([(int) $early->getId(), (int) $late->getId(), (int) $never->getId()], $this->rowIds($crawler));
    }

    public function testPaginatesWithTheTotalAndKeepsTheSortAcrossPages(): void
    {
        $client = $this->loggedClient();
        $token = $this->marker();
        $never = $this->listed($token);
        for ($index = 0; $index < AdminLinkRepository::PER_PAGE; ++$index) {
            $this->listed($token, ['announcedAt' => sprintf('-%d minutes', $index + 1)]);
        }

        $crawler = $client->request('GET', sprintf('/admin/liens?q=%s&tri=annonce', $token));
        self::assertSelectorTextSame('[data-test="admin-link-total"]', '51 liens');
        self::assertCount(AdminLinkRepository::PER_PAGE, $this->rowIds($crawler));
        self::assertNotContains((int) $never->getId(), $this->rowIds($crawler));
        $client->click($crawler->filter('[data-test="pager-next"]')->link());

        self::assertSame([(int) $never->getId()], $this->rowIds($client->getCrawler()));
    }
}
