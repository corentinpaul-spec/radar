<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\KernelBrowser;

final class AnnouncementRoutingTest extends AnnouncementChannelWebTestCase
{
    public function testMemberLinkGoesToTheSpaceOfItsTypeOtherwiseToTheGeneralDefault(): void
    {
        $client = $this->loggedClient();
        $videos = $this->createChannel('VIDEOS-' . uniqid());
        $this->route(['youtube' => $videos]);

        $this->add($client, 'https://www.youtube.com/watch?v=' . uniqid('routage'));
        self::assertSame([$videos->getWebhook()->space], $this->googleSpacesReached());

        $this->add($client, 'https://example.com/article-' . uniqid('routage-'));
        self::assertSame([self::FIXTURE_SPACE], $this->googleSpacesReached());
    }

    public function testFollowedSourceArticleWithoutRssChannelGoesToTheDefaultEvenWithATypeRule(): void
    {
        $client = $this->loggedClient();
        $this->route(['rss' => null, 'article' => $this->createChannel('ARTICLES-' . uniqid())]);

        $article = $this->fetchNewArticle($client);

        self::assertSame([self::FIXTURE_SPACE], $this->googleSpacesReached());
        self::assertNotNull($this->linkRepository()->findOneByNormalizedUrl($article)?->getAnnouncedAt());
    }

    public function testFollowedSourceArticleGoesToTheRssChannelWhenThereIsOne(): void
    {
        $client = $this->loggedClient();
        $rss = $this->createChannel('FLUX-' . uniqid());
        $this->route(['rss' => $rss]);

        $this->fetchNewArticle($client);

        self::assertSame([$rss->getWebhook()->space], $this->googleSpacesReached());
    }

    private function add(KernelBrowser $client, string $url): void
    {
        $this->submit($client, ['url' => $url, 'categories' => [$this->categoryId('Agents')]]);
        self::assertResponseRedirects('/');
    }

    /** Suit une source, puis la relève avec un article qu'elle n'a pas encore vu : son adresse normalisée. */
    private function fetchNewArticle(KernelBrowser $client): string
    {
        $run = uniqid();
        $feedUrl = 'https://example.com/feed/journal?run=' . $run;
        $this->follow($client, $feedUrl);
        $this->forget($this->source($feedUrl), $run . '-2');

        $client->submit($this->rowForm($client, $feedUrl, 'source-fetch'));
        self::assertResponseRedirects('/sources');

        return 'https://example.com/article-' . $run . '-2';
    }
}
