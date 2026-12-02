<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use Symfony\Component\DomCrawler\Crawler;

final class AdminAnnouncementChannelDefaultTest extends AnnouncementChannelWebTestCase
{
    public function testDefaultChannelCanBeEditedButNotRemoved(): void
    {
        $client = $this->loggedClient();

        $crawler = $client->request('GET', '/channels');
        $default = $this->row($crawler, 'Google Chat');
        self::assertCount(1, $default->filter('[data-test="channel-default"]'));
        self::assertCount(0, $default->filter('[data-test="channel-remove"]'));
        self::assertCount(1, $default->filter('[data-test="channel-edit"]'));
    }

    public function testWithoutDefaultChannelOnlyItsDeclarationIsOffered(): void
    {
        $client = $this->loggedClient();

        $this->withoutDefaultChannel(static function () use ($client): void {
            $client->request('GET', '/channels');
            self::assertSelectorExists('[data-test="channel-default-missing"]');
            self::assertSelectorNotExists('[data-test="channel-default"]');
            self::assertSelectorNotExists('[data-test="routing-form"]');
            self::assertSelectorTextContains('[data-test="channel-list"]', 'Google Chat');

            $client->request('POST', '/channels/routage');
            self::assertResponseRedirects('/channels');
            $client->followRedirect();
            self::assertSelectorTextContains('[role="alert"]', 'Déclarez d\'abord le channel par défaut.');
        });
    }

    private function row(Crawler $crawler, string $name): Crawler
    {
        return $crawler
            ->filter('[data-test="channel-row"]')
            ->reduce(
                static fn(Crawler $row): bool => $name === trim($row->filter('[data-test="channel-row-name"]')->text()),
            );
    }
}
